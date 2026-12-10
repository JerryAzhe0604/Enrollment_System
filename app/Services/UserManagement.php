<?php

namespace App\Services;

use App\Models\User;
use App\Models\AccountChangeLog;
use App\Observers\AccountAccessObserver;
use App\Observers\AccountAuditObserver;
use Closure;
use SplSubject;
use SplObserver;
use SplObjectStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** Module Subject. Every operation publishes lifecycle notifications to observers. */
class UserManagement implements SplSubject {
    private SplObjectStorage $observers;
    private array $events=[];
    private const WRITES=['createAccount','updateAccount','changeAccountStatus','updateProfile','changeOwnPassword','resetPassword'];

    public function __construct(private AccountAccessObserver $accessObserver,private AccountAuditObserver $auditObserver){
        $this->observers=new SplObjectStorage;
        $this->attach($accessObserver);$this->attach($auditObserver);
    }
    public function attach(SplObserver $observer):void{$this->observers->offsetSet($observer);}
    public function detach(SplObserver $observer):void{$this->observers->offsetUnset($observer);}
    public function notify():void{
        if(!$this->events)return;
        foreach($this->observers as $observer)$observer->update($this);
    }
    public function event():array{return $this->events?$this->events[array_key_last($this->events)]:[];}
    public function updateEvent(array $values):void{
        if(!$this->events)throw new \LogicException('There is no active module operation.');
        $key=array_key_last($this->events);$this->events[$key]=array_replace($this->events[$key],$values);
    }
    private function execute(string $action,?User $actor,?User $target,?Request $request,string $reason,Closure $operation):mixed{
        if(!$this->observers->offsetExists($this->accessObserver)||!$this->observers->offsetExists($this->auditObserver)){
            throw new \LogicException('Required module observers are not attached.');
        }
        $authorized=false;
        foreach($this->events as $parent)$authorized=$authorized||($parent['service_authorized']??false);
        $write=in_array($action,self::WRITES,true);
        $this->events[]=['action'=>$action,'phase'=>'authorize','actor'=>$actor,'target'=>$target,
            'request'=>$request,'reason'=>$reason,'before'=>[],'service_authorized'=>$authorized];
        try{
            $this->notify(); // Access observer can stop an unauthorized operation.
            $run=function()use($action,$target,$write,$operation){
                if($write){
                    if(in_array($action,['createAccount','updateAccount','changeAccountStatus'],true)){
                        User::where('role','admin')->orderBy('id')->lockForUpdate()->get();
                    }
                    if($target)$this->updateEvent(['target'=>User::whereKey($target->id)->lockForUpdate()->firstOrFail()]);
                }
                $this->updateEvent(['phase'=>'before']);$this->notify();
                $result=$operation();
                $subject=$result instanceof User?$result:$this->event()['target'];
                if($write&&$subject instanceof User)$subject=$subject->fresh();
                $this->updateEvent(['phase'=>'after','target'=>$subject]);
                $this->notify(); // Audit observer writes inside the same transaction.
                return $result;
            };
            return $write?DB::transaction($run):$run();
        }finally{array_pop($this->events);}
    }
    public function login(Request $request):void{$this->execute('login',$request->user(),null,$request,'Login.',fn()=>$this->performLogin($request));}
    public function logout(Request $request):void{$this->execute('logout',$request->user(),null,$request,'Logout.',fn()=>$this->performLogout($request));}
    public function currentProfile(User $actor):User{return $this->execute('currentProfile',$actor,$actor,null,'Read own profile.',fn()=>$this->performCurrentProfile($actor));}
    public function accountForm(User $actor,?User $target=null):User{return $this->execute('accountForm',$actor,$target,null,'Account form.',fn()=>$this->performAccountForm($actor,$target));}
    public function accounts(User $actor,array $input):mixed{return $this->execute('accounts',$actor,null,null,'Account list.',fn()=>$this->performAccounts($actor,$input));}
    public function accountDetails(User $actor,User $target):array{return $this->execute('accountDetails',$actor,$target,null,'Account details.',fn()=>$this->performAccountDetails($actor,$target));}
    public function history(User $actor,array $input):mixed{return $this->execute('history',$actor,null,null,'Read account history.',fn()=>$this->performHistory($actor,$input));}
    public function createAccount(User $actor,array $data,string $reason='Account created by administrator.'):User{return $this->execute('createAccount',$actor,null,null,is_string($data['change_reason']??null)?$data['change_reason']:$reason,fn()=>$this->performCreateAccount($actor,$data,$reason));}
    public function updateAccount(User $actor,User $target,array $data):User{return $this->execute('updateAccount',$actor,$target,null,is_string($data['change_reason']??null)?$data['change_reason']:'Account update.',fn()=>$this->performUpdateAccount($actor,$target,$data));}
    public function changeAccountStatus(User $actor,User $target,string $desired,string $reason):User{return $this->execute('changeAccountStatus',$actor,$target,null,$reason,fn()=>$this->performChangeAccountStatus($actor,$target,$desired,$reason));}
    public function updateProfile(Request $request):void{$this->execute('updateProfile',$request->user(),$request->user(),$request,'Self-service profile update.',fn()=>$this->performUpdateProfile($request));}
    public function changeOwnPassword(Request $request):void{$this->execute('changeOwnPassword',$request->user(),$request->user(),$request,'Own password change.',fn()=>$this->performChangeOwnPassword($request));}
    public function sendPasswordReset(Request $request):void{$this->execute('sendPasswordReset',null,null,$request,'Password reset request.',fn()=>$this->performSendPasswordReset($request));}
    public function resetPassword(Request $request):void{$this->execute('resetPassword',null,null,$request,'Password reset.',fn()=>$this->performResetPassword($request));}
    public function lecturerDirectory(array $input):mixed{return $this->execute('lecturerDirectory',null,null,null,'Lecturer API read.',fn()=>$this->performLecturerDirectory($input));}
    public function userForService(int $id):mixed{return $this->execute('userForService',null,null,null,'User API read.',fn()=>$this->performUserForService($id));}
    public function linkedRecordsFor(User $actor,User $user):array{return $this->execute('linkedRecordsFor',$actor,$user,null,'Linked-record service read.',fn()=>$this->performLinkedRecordsFor($actor,$user));}
    public function ensureCurrentSession(Request $request,Closure $next):Response{return $this->execute('ensureCurrentSession',$request->user(),$request->user(),$request,'Session check.',fn()=>$this->performEnsureCurrentSession($request,$next));}
    public function authorizeServiceRequest(Request $request,Closure $next):Response{return $this->execute('authorizeServiceRequest',$request->user(),null,$request,'Service-token check.',fn()=>$this->performAuthorizeServiceRequest($request,$next));}

    // Operation implementations reuse Laravel Auth, validation, Eloquent and HTTP.
    private function performLogin(Request $request):void{
        $request->merge(['email'=>strtolower(trim((string)$request->input('email')))]);
        $credentials=$request->validate(['email'=>['required','email'],'password'=>['required','string']]);
        $key=hash('sha256',$credentials['email'].'|'.$request->ip());
        if(RateLimiter::tooManyAttempts($key,5)){
            throw ValidationException::withMessages(['email'=>'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }
        $signedIn=Auth::guard('web')->attemptWhen(
            $credentials+['account_status'=>'active'],
            function(User $user)use($request):bool{
                // Laravel calls this only after the new credentials are valid.
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return true;
            }
        );
        if(!$signedIn){
            RateLimiter::hit($key,60);
            throw ValidationException::withMessages(['email'=>'Unable to sign in. Check your details or contact the administrator.']);
        }
        RateLimiter::clear($key);$request->session()->regenerate();
        $request->session()->put('auth_version',$request->user()->auth_version);
    }
    private function performLogout(Request $request):void{
        Auth::guard('web')->logout();$request->session()->invalidate();$request->session()->regenerateToken();
    }
    private function performCurrentProfile(User $actor):User{
        return $actor;
    }
    private function performAccountForm(User $actor,?User $target=null):User{
        return $target??new User;
    }
    private function performAccounts(User $actor,array $input){

        $f=Validator::make($input,['search'=>['nullable','string','max:100'],
            'role'=>['nullable',Rule::in(User::ROLES)],'status'=>['nullable',Rule::in(User::STATUSES)]])->validate();
        return User::query()->when($f['search']??null,fn($q,$v)=>$q->where(fn($q)=>$q->where('name','like','%'.$v.'%')
            ->orWhere('email','like','%'.$v.'%')->orWhere('university_id','like','%'.$v.'%')))
            ->when($f['role']??null,fn($q,$v)=>$q->where('role',$v))
            ->when($f['status']??null,fn($q,$v)=>$q->where('account_status',$v))
            ->orderBy('name')->paginate(15)->withQueryString();
    }
    private function performAccountDetails(User $actor,User $target):array{

        return ['user'=>$target,'changes'=>$target->accountChanges()->latest('id')->limit(5)->get(),
            'linkedRecords'=>$this->linkedRecordsFor($actor,$target)];
    }
    private function performHistory(User $actor,array $input){

        $f=Validator::make($input,['subject_id'=>['nullable','integer'],
            'action'=>['nullable','string','max:60'],'from'=>['nullable','date_format:Y-m-d'],
            'to'=>['nullable','date_format:Y-m-d']])->validate();
        return AccountChangeLog::query()->when($f['subject_id']??null,fn($q,$v)=>$q->where('subject_user_id',$v))
            ->when($f['action']??null,fn($q,$v)=>$q->where('action',$v))
            ->when($f['from']??null,fn($q,$v)=>$q->whereDate('created_at','>=',$v))
            ->when($f['to']??null,fn($q,$v)=>$q->whereDate('created_at','<=',$v))
            ->latest('id')->paginate(20)->withQueryString();
    }
    private function performCreateAccount(User $actor,array $data,string $reason='Account created by administrator.'):User{
        $data=$this->validateAccount($data,null);
        $reason=$data['change_reason']??$reason;
        return DB::transaction(function()use($actor,$data,$reason){
            $user=new User;
            $user->forceFill($this->fields($data)+['password'=>Hash::make($data['password']),
                'account_status'=>'active','password_set_at'=>now(),'auth_version'=>1]);
            $user->save();

            return $user;
        });
    }
    private function performUpdateAccount(User $actor,User $target,array $data):User{
        $data=$this->validateAccount($data,$target);
        return DB::transaction(function()use($actor,$target,$data){
            $admins=User::where('role','admin')->orderBy('id')->lockForUpdate()->get();
            $user=User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            $status=$data['account_status'];
            $this->protectAdministrators($actor,$user,$data['role'],$status,$admins);
            if($status==='active'&&!$user->password_set_at&&empty($data['password'])){
                throw ValidationException::withMessages(['password'=>'Set a password before activating this account.']);
            }
            $emailChanged=$user->email!==$data['email'];
            $user->forceFill($this->fields($data));$user->account_status=$status;
            if($emailChanged)$user->email_verified_at=null; // Standard legacy column; not used for access.
            if(!empty($data['password'])){
                $user->password=Hash::make($data['password']);$user->password_set_at=now();
            }
            $user->auth_version++;$user->remember_token=Str::random(60);
            $user->save();

            return $user;
        });
    }
    private function performChangeAccountStatus(User $actor,User $target,string $desired,string $reason):User{

        Validator::make(['status'=>$desired,'reason'=>$reason],['status'=>['required',Rule::in(User::STATUSES)],'reason'=>['required','string','max:500']])->validate();
        return DB::transaction(function()use($actor,$target,$desired,$reason){
            $admins=User::where('role','admin')->orderBy('id')->lockForUpdate()->get();
            $user=User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            $this->protectAdministrators($actor,$user,$user->role,$desired,$admins);
            if($desired==='active'&&!$user->password_set_at){
                throw ValidationException::withMessages(['account_status'=>'Open Edit account and assign a password before activating this account.']);
            }
            $user->forceFill(['account_status'=>$desired,'auth_version'=>$user->auth_version+1,
                'remember_token'=>Str::random(60)]);
            $user->save();

            return $user;
        });
    }
    private function protectAdministrators(User $actor,User $user,string $role,string $status,$admins):void{
        if($actor->id===$user->id&&($role!=='admin'||$status!=='active')){
            throw ValidationException::withMessages(['account_status'=>'You cannot remove your own admin access.']);
        }
        if($user->role==='admin'&&$user->account_status==='active'&&($role!=='admin'||$status!=='active')
            &&$admins->where('account_status','active')->count()<=1){
            throw ValidationException::withMessages(['account_status'=>'The last active administrator must remain active.']);
        }
    }
    private function fields(array $data):array{
        return ['name'=>$data['name'],'email'=>strtolower(trim($data['email'])),
            'university_id'=>strtoupper(trim($data['university_id'])),'phone'=>$data['phone']??null,'role'=>$data['role'],
            'enrollment_eligible'=>$data['role']==='student'?(bool)($data['enrollment_eligible']??false):null,
            'eligibility_reason'=>$data['role']==='student'&&empty($data['enrollment_eligible'])?($data['eligibility_reason']??null):null];
    }

    private function performUpdateProfile(Request $request):void{
        $user=$this->currentProfile($request->user());
        $request->merge(['email'=>strtolower(trim((string)$request->input('email')))]);
        $data=$request->validate(['name'=>['required','string','max:100'],
            'email'=>['required','email','max:255',Rule::unique('users')->ignore($user->id)],'phone'=>['nullable','string','max:30'],
            'current_password'=>[Rule::requiredIf($request->input('email')!==$user->email),'nullable','current_password:web'],
            'role'=>['prohibited'],'account_status'=>['prohibited'],'university_id'=>['prohibited'],
            'enrollment_eligible'=>['prohibited'],'eligibility_reason'=>['prohibited'],'email_verified_at'=>['prohibited'],
            'password'=>['prohibited'],'auth_version'=>['prohibited']]);
        $changed=$data['email']!==$user->email;
        DB::transaction(function()use($user,$data,$changed){
            $locked=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $locked->fill(array_intersect_key($data,array_flip(['name','email','phone'])));
            if($changed){$locked->email_verified_at=null;$locked->auth_version++;$locked->remember_token=Str::random(60);}
            $locked->save();
            $user->setRawAttributes($locked->getAttributes(),true);
        });
        $request->session()->put('auth_version',$user->auth_version);
    }
    private function performChangeOwnPassword(Request $request):void{
        $user=$this->currentProfile($request->user());
        $data=$request->validate(['current_password'=>['required','current_password:web'],
            'password'=>['required','confirmed','different:current_password',PasswordRule::min(12)->mixedCase()->numbers()]]);
        DB::transaction(function()use($user,$data){
            $locked=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill(['password'=>Hash::make($data['password']),'password_set_at'=>now(),
                'auth_version'=>$locked->auth_version+1,'remember_token'=>Str::random(60)])->save();
            $user->setRawAttributes($locked->getAttributes(),true);
        });
        $request->session()->regenerate();$request->session()->put('auth_version',$user->auth_version);
    }
    private function performSendPasswordReset(Request $request):void{
        $request->merge(['email'=>strtolower(trim((string)$request->input('email')))]);
        $data=$request->validate(['email'=>['required','email','max:255']]);
        if(User::where('email',$data['email'])->where('account_status','active')->exists()){
            try{Password::sendResetLink(['email'=>$data['email'],'account_status'=>'active']);}
            catch(\Throwable $e){report($e);}
        }
    }
    private function performResetPassword(Request $request):void{
        $request->merge(['email'=>strtolower(trim((string)$request->input('email')))]);
        $request->validate(['token'=>['required','string'],'email'=>['required','email','max:255'],
            'password'=>['required','confirmed','max:128',PasswordRule::min(12)->mixedCase()->numbers()]]);
        $status=Password::reset($request->only('email','password','password_confirmation','token')+['account_status'=>'active'],
            function(User $account,string $password){
                DB::transaction(function()use($account,$password){
                    $locked=User::whereKey($account->id)->lockForUpdate()->firstOrFail();
                    if($locked->account_status!=='active')throw ValidationException::withMessages(['email'=>'This account is unavailable.']);
                    $locked->forceFill(['password'=>Hash::make($password),'password_set_at'=>now(),
                        'auth_version'=>$locked->auth_version+1,'remember_token'=>Str::random(60)])->save();
                    $account->setRawAttributes($locked->getAttributes(),true);
                });
                event(new \Illuminate\Auth\Events\PasswordReset($account));
            });
        if($status!==Password::PASSWORD_RESET)throw ValidationException::withMessages(['email'=>'The password link is invalid, expired, or unavailable.']);
    }
    private function validateAccount(array $input,?User $target):array{
        $creating=$target===null;$id=$target?->id;
        $input['email']=strtolower(trim((string)($input['email']??'')));
        $input['university_id']=strtoupper(trim((string)($input['university_id']??'')));
        return Validator::make($input,[
            'change_reason'=>[$creating?'nullable':'required','string','max:500'],
            'name'=>['required','string','max:100'],'email'=>['required','email','max:255',Rule::unique('users')->ignore($id)],
            'university_id'=>['required','string','max:40','regex:/^[A-Za-z0-9_-]+$/',Rule::unique('users')->ignore($id)],
            'phone'=>['nullable','string','max:30'],'role'=>['required',Rule::in(User::ROLES)],
            'password'=>[Rule::requiredIf($creating||($target&&!$target->password_set_at&&($input['account_status']??null)==='active')),
                'nullable','confirmed','max:128',PasswordRule::min(12)->mixedCase()->numbers()],
            'account_status'=>[$creating?'prohibited':'required',Rule::in(User::STATUSES)],
            'enrollment_eligible'=>[Rule::requiredIf(($input['role']??null)==='student'),'nullable','boolean'],
            'eligibility_reason'=>[Rule::requiredIf(($input['role']??null)==='student'&&empty($input['enrollment_eligible'])),
                'nullable','string','max:500'],
        ])->validate();
    }
    private function performLecturerDirectory(array $input){
        $filters=Validator::make($input,['page'=>['nullable','integer','min:1'],
            'per_page'=>['nullable','integer','min:1','max:100']])->validate();
        $users=User::where('role','lecturer')->where('account_status','active')
            ->orderBy('name')->orderBy('id')->paginate($filters['per_page']??25);
        return ['data'=>$users->getCollection()->map(fn(User $user)=>$this->publicFields($user))->values(),
            'meta'=>['current_page'=>$users->currentPage(),'last_page'=>$users->lastPage(),'total'=>$users->total()]];
    }

    private function performUserForService(int $id){
        $user=User::whereIn('role',['student','lecturer'])->findOrFail($id);
        return ['data'=>$this->publicFields($user)];
    }

    private function publicFields(User $user): array {
        return ['id'=>$user->id,'name'=>$user->name,'role'=>$user->role,
            'account_status'=>$user->account_status,
            'enrollment_eligible'=>$user->role==='student'?(bool)$user->enrollment_eligible:null];
    }
    private function performLinkedRecordsFor(User $actor,User $user): array {

        $service=match($user->role){'lecturer'=>'classes','student'=>'enrollments',default=>null};
        if(!$service)return $this->result('not_applicable','No linked-record service is used for this role.');
        $settings=config('user_management_services.'.$service,[]);
        $base=rtrim((string)($settings['url']??''),'/');$token=(string)($settings['token']??'');
        $parts=parse_url($base);
        if(!$parts||filter_var($base,FILTER_VALIDATE_URL)===false||!in_array($parts['scheme']??'',['http','https'],true)||empty($parts['host'])
            ||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])
            ||strlen($token)<32){
            return $this->result('not_configured','The linked-record service has not been configured.');
        }
        $query=$service==='classes'?['lecturerId'=>$user->id]:['studentId'=>$user->id];
        try{
            $response=Http::acceptJson()->withToken($token)->connectTimeout(2)->timeout(5)
                ->withOptions(['allow_redirects'=>false])->get($base.'/api/'.$service,$query);
            if(!$response->successful())return $this->unavailable();
            $payload=$response->json();
            if(!is_array($payload))return $this->unavailable();
            $rows=$payload['data']??$payload;
            if(!is_array($rows)||!array_is_list($rows))return $this->unavailable();
            // This review panel intentionally requests one page, and declares truncation.
            $records=[];
            foreach($rows as $row){
                if(!is_array($row))return $this->unavailable();
                $owner=$service==='classes'?'lecturer_id':'student_id';
                $idKey=$service==='classes'?'class_id':'id';
                if(!$this->positiveInteger($row[$owner]??null)||(int)$row[$owner]!==$user->id
                    ||!$this->positiveInteger($row[$idKey]??null)||!is_string($row['status']??null))return $this->unavailable();
                if($service==='classes'){
                    if(!is_string($row['class_name']??null)||!is_string($row['section']??null))return $this->unavailable();
                    $summary=mb_substr($row['class_name'],0,100).' — '.mb_substr($row['section'],0,30);
                }else{
                    if(!$this->positiveInteger($row['class_id']??null))return $this->unavailable();
                    $summary='Class #'.(int)$row['class_id'];
                }
                $records[]=['id'=>(int)$row[$idKey],'summary'=>$summary,'status'=>mb_substr($row['status'],0,30)];
                if(count($records)>=100)break;
            }
            return ['state'=>'available','message'=>$records?'Linked records received.':'No records returned by the service.',
                'records'=>$records,
                'partial'=>count($rows)>100||((int)($payload['meta']['last_page']??1)>1)];
        }catch(ConnectionException $e){
            return $this->unavailable();
        }catch(\JsonException $e){
            return $this->unavailable();
        }
    }

    private function positiveInteger(mixed $value): bool {
        return (is_int($value)||is_string($value))&&filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])!==false;
    }
    private function result(string $state,string $message): array {
        return ['state'=>$state,'message'=>$message,'records'=>[],'partial'=>false];
    }
    private function unavailable(): array {
        return $this->result('unavailable','Linked records are unavailable. No conclusion about linked history can be made.');
    }
    private function performEnsureCurrentSession(Request $request,Closure $next):Response{return $next($request);}
    private function performAuthorizeServiceRequest(Request $request,Closure $next):Response{return $next($request)->withHeaders(['Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff']);}
}
