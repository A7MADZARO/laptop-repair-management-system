<?php
namespace App\Http\Controllers;
use App\Http\AccountPage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class UserController {
 private function manager(Request $r){abort_unless($r->user()->role==='manager',403);}
 private function staff(Request $r){abort_unless(in_array($r->user()->role,['staff','manager']),403);}
 public function technicians(Request $r){
   $this->staff($r);
   $openOrders = DB::table('repair_orders')->selectRaw('count(*)')
     ->whereColumn('technician_id', 'users.id')->whereNotIn('status', ['Delivered','Cancelled']);
   return ['data'=>User::where('role','technician')->where('is_active',true)
     ->select(['id','name'])->selectSub($openOrders,'open_orders_count')
     ->orderBy('name')->orderBy('id')->get()];
 }
 public function employees(Request $r)
 {
   $this->manager($r);
   $filters = $r->validate([
     'role'=>'sometimes|in:technician,staff',
     'is_active'=>'sometimes|in:0,1,true,false',
     'per_page'=>'sometimes|integer|min:1|max:100',
   ]);
   $query = User::whereIn('role', ['staff','technician']);
   if (isset($filters['role'])) {
     $query->where('role', $filters['role']);
   }
   if (isset($filters['is_active'])) {
     $query->where('is_active', $r->boolean('is_active'));
   }
   $page = $query->orderBy('id')->paginate($filters['per_page'] ?? 20);

   // Include a warning before the manager deactivates a technician. Limit
   // the lookup to this page and keep the existing paginator fields.
   $techs = $page->getCollection()->where('role','technician')->where('is_active',true);
   $orders = DB::table('repair_orders')->whereIn('technician_id', $techs->pluck('id'))
     ->whereNotIn('status', ['Cancelled','Delivered'])->orderBy('id')
     ->get(['technician_id','order_number'])->groupBy('technician_id');
   foreach ($techs as $tech) {
     $numbers = $orders->get($tech->id, collect())->pluck('order_number');
     if ($numbers->isNotEmpty()) {
       $label = $r->getPreferredLanguage(['en','ar']) === 'ar'
         ? 'تحقّق من إعادة تعيين هذه الطلبات قبل التعطيل' : 'Review open assignments before deactivation';
       $tech->deactivation_warning = $label.' — '.$numbers->implode(', ');
       $tech->open_order_numbers = $numbers->all();
     }
   }
   $data = $page->toArray();
   $data['meta'] = array_intersect_key($data, array_flip(['current_page','per_page','last_page','total']));
   return $data;
 }
 public function createEmployee(Request $r){$this->manager($r);$v=$r->validate(['name'=>'required|string|max:255','email'=>'required|email|unique:users,email','phone'=>'required|string|max:30','role'=>'required|in:staff,technician']);
   return DB::transaction(function () use ($r, $v) {
     $employee = User::create($v + ['is_active' => true]);
     app(ActivationController::class)->invite($r, $employee->id);
     return response()->json(['data' => $employee], 201);
   });
 }
 public function editEmployee(Request $r,int $id){$this->manager($r);$u=User::whereIn('role',['staff','technician'])->findOrFail($id);$v=$r->validate(['name'=>'sometimes|required|string|max:255','phone'=>'sometimes|required|string|max:30','role'=>'sometimes|in:staff,technician']);$u->update($v);return ['data'=>$u];}
 public function status(Request $r,int $id){$this->manager($r);$v=$r->validate(['is_active'=>'required|boolean']);return DB::transaction(function()use($id,$v){$u=User::whereIn('role',['staff','technician'])->lockForUpdate()->findOrFail($id);$u->update($v);if(!$v['is_active'])$u->tokens()->delete();return ['data'=>$u];});}
 public function customers(Request $r){$this->staff($r);$q=User::where('role','customer');if($r->filled('search')){$s='%'.$r->search.'%';$q->where(fn($x)=>$x->where('name','like',$s)->orWhere('phone','like',$s)->orWhere('email','like',$s));}return $q->paginate(20);}
 public function createCustomer(Request $r){
   $this->staff($r);
   $v = $r->validate(['name'=>'required|string|max:255','phone'=>'required|string|max:30','email'=>'nullable|email|max:255']);
   $lang = AccountPage::language($r);
   return DB::transaction(function () use ($v, $lang) {
     $matches = User::where(function ($query) use ($v) {
       $query->where('role', 'customer')->where('phone', $v['phone']);
     });
     if (!empty($v['email'])) {
       $matches->orWhere('email', $v['email']);
     }
     $users = $matches->lockForUpdate()->get();
     abort_if($users->contains(fn($u) => $u->role !== 'customer'), 422, 'Email unavailable.');
     abort_if($users->count() > 1, 409, 'Multiple customers match. Check phone and email.');
     if ($users->isNotEmpty()) {
       return response()->json(['data' => $users->first()], 200);
     }

     $customer = User::create($v + ['role'=>'customer','is_active'=>true]);
     if ($customer->email) {
       $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('customer.activate', now()->addDay(), ['id'=>$customer->id, 'lang'=>$lang]);
       \Illuminate\Support\Facades\Mail::raw(trans('account.email.password', [], $lang).$url,
         fn($message) => $message->to($customer->email)->subject(trans('account.email.customer', [], $lang)));
     }
     return response()->json(['data'=>$customer], 201);
   }, 3);
 }
}
