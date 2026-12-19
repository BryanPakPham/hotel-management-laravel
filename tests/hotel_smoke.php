<?php

// Chạy riêng bằng php tests/hotel_smoke.php. Chỉ dùng SQLite trong bộ nhớ.
use App\Http\Controllers\Admin\RoomTypeController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Receptionist\StayController;
use App\Http\Controllers\Receptionist\InvoiceController;
use App\Http\Controllers\Receptionist\ServiceController;
use App\Models\User;
use App\Models\RoomType;
use App\Services\RoomAssignmentService;
use App\Services\RoomAvailabilityService;
use App\Services\CouponService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

if (PHP_SAPI !== 'cli' && !defined('HOTEL_LOCAL_TEST')) {
    exit(1);
}
chdir(dirname(__DIR__));
foreach (['APP_ENV'=>'testing','APP_KEY'=>str_repeat('z',32),'DB_CONNECTION'=>'sqlite','DB_DATABASE'=>':memory:','DB_URL'=>'','SESSION_DRIVER'=>'array','CACHE_STORE'=>'array','LOG_CHANNEL'=>'single','BCRYPT_ROUNDS'=>'4'] as $k=>$v) {
    $_ENV[$k]=$_SERVER[$k]=$v;
}
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
if ($app->configurationIsCached()) {
    throw new RuntimeException('Run php artisan config:clear before the tests.');
}
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !$app->environment('testing')) {
    throw new RuntimeException('Expected isolated SQLite database.');
}
foreach(glob(database_path('migrations/*.php')) as $migration) {
    (require $migration)->up();
}
Storage::fake('public');
Carbon::setTestNow('2026-12-19 15:00:00');
view()->share('errors',new Illuminate\Support\ViewErrorBag);
function checkHotel($condition, $name) {
    if (!$condition) {
        throw new RuntimeException('FAILED '.$name.' '.session('error',''));
    }
    echo "PASS $name\n";
}
function invalidHotel($fn, $name) {
    try { $fn(); } catch (ValidationException $e) {checkHotel(true,$name);return;}
    throw new RuntimeException('Accepted '.$name);
}
function formHotel($data=[], $files=[]) {
    $r = Request::create('/', 'POST', $data, [], $files);
    $r->setUserResolver(fn()=>auth()->user());
    return $r;
}
function itemHotel($t,$id) {return DB::table($t)->find($id);}
function roomHotel($type,$number,$status='available') {
    return ['room_type_id'=>$type,'room_number'=>(string)$number,'floor'=>3,'status'=>$status];
}
function bookHotel($type,$from,$to,$room=null,$state='pending',$user=2) {
    $id=DB::table('bookings')->insertGetId(['booking_code'=>uniqid(),'user_id'=>$user,'guest_name'=>'Guest','guest_phone'=>'123','check_in_date'=>'2026-12-'.$from,'check_out_date'=>'2026-12-'.$to,'status'=>$state,'num_adults'=>2]);
    $line=DB::table('booking_rooms')->insertGetId(['booking_id'=>$id,'room_type_id'=>$type,'room_id'=>$room,'price_per_night'=>1000000]);
    return [$id,$line];
}
function imageHotel($n) {
    return new UploadedFile(database_path("seeders/assets/room-images/deluxe-$n.jpg"), "sample$n.jpg",'image/jpeg',null,true);
}

$admin=User::create(['name'=>'Admin','email'=>'admin@example.org','role'=>'admin','password'=>'test-only','is_active'=>true]);
$customer=User::create(['name'=>'Guest','email'=>'guest@example.org','role'=>'customer','password'=>'test-only','is_active'=>true]);
auth()->setUser($admin);
$staff = new StaffController();
$emp = ['name'=>'Reception','email'=>'front@example.org','role'=>'admin','is_active'=>1];
$staff->store(formHotel($emp+['password'=>'test-only','password_confirmation'=>'test-only']));
$agent=User::findOrFail(3);
checkHotel($agent->role==='receptionist' && Illuminate\Support\Facades\Hash::check('test-only',$agent->password),'staff role + hash');
$staff->update(formHotel(['is_active'=>0]+$emp),3);
checkHotel(!User::find(3)->is_active,'lock staff');
$staff->update(formHotel($emp),3);
checkHotel(User::find(3)->is_active,'unlock staff');
try { $staff->edit(1); throw new RuntimeException('unscoped staff'); }
catch (Illuminate\Database\Eloquent\ModelNotFoundException $e) {checkHotel(true,'staff scope');}

$types = new RoomTypeController();
$rooms = new RoomController();
$av = new RoomAvailabilityService();
$assign = new RoomAssignmentService();
$base=['name'=>'Deluxe','base_price'=>1000000,'max_adults'=>3,'max_children'=>1,'bed_type'=>'Double','area'=>35,'is_active'=>1];
$types->store(formHotel($base+['cover'=>'new-1'],['images'=>[imageHotel(1),imageHotel(2)]]));
$images=RoomType::find(1)->images;
checkHotel($images->count()===2 && $images[1]->is_primary && Storage::disk('public')->exists($images[1]->path),'two real images + primary');
$rooms->store(formHotel(roomHotel(1,301)));
$rooms->store(formHotel(roomHotel(1,302)));
checkHotel(DB::table('room_images')->count()===2 && str_contains($rooms->edit('1')->render(),$images[1]->url) && str_contains($rooms->edit('2')->render(),$images[1]->url),'shared photos 301 and 302');
$types->update(formHotel($base+['remove_images'=>[$images[1]->id],'image_order'=>['new-0'=>1,'old-1'=>2],'cover'=>'new-0'], ['images'=>[imageHotel(3)]]),'1');
$cover=RoomType::find(1)->images()->where('is_primary',1)->first();
checkHotel($cover->id===3 && $cover->sort_order===1 && !Storage::disk('public')->exists($images[1]->path),'replace cover, reorder, delete');
checkHotel(str_contains($rooms->index(formHotel())->render(),$cover->url),'room list cover');
$customerRooms=new App\Http\Controllers\Customer\RoomController();
checkHotel(str_contains($customerRooms->show(formHotel(),RoomType::find(1))->render(), $cover->url),'customer gallery');
invalidHotel(fn()=>$types->update(formHotel($base+['remove_images'=>[999]]),'1'),'reject unrelated image');
invalidHotel(fn()=>$rooms->store(formHotel(roomHotel(1,300,'occupied'))),'no occupied on create');
for ($i=2;$i<=6;$i++) {
    $types->store(formHotel(['name'=>'Category'.$i]+$base));
    $rooms->store(formHotel(roomHotel($i,$i==3 ? 303 : $i*100+1)));
}
[$b,$l]=bookHotel(2,21,24);
$rooms->destroy('3');
checkHotel(itemHotel('rooms',3)!==null,'last room for pending protected');
invalidHotel(fn()=>$rooms->update(formHotel(roomHotel(2,201,'maintenance')),'3'),'maintenance pending');
invalidHotel(fn()=>$types->update(formHotel(['max_adults'=>1,'name'=>'Category2']+$base),'2'),'capacity protected');
$types->update(formHotel(['is_active'=>0,'name'=>'Category2']+$base),'2');
checkHotel(!RoomType::find(2)->is_active && !$customerRooms->index(formHotel())->getData()['roomTypes']->contains('id',2),'inactive hidden');
$assign->confirm($b,[$l=>3]);
checkHotel(itemHotel('bookings',$b)->status==='confirmed','old booking allowed after stop sale');
invalidHotel(fn()=>$rooms->update(formHotel(roomHotel(1,201)),'3'),'cannot retype reserved');
invalidHotel(fn()=>$assign->noShow($b),'too early for no show');
[$b,$l]=bookHotel(3,10,12);
invalidHotel(fn()=>$assign->confirm($b,[$l=>4]),'expired confirmation');
[$b,$l]=bookHotel(3,17,20,4,'confirmed');
$assign->noShow($b);
checkHotel(itemHotel('bookings',$b)->status==='no_show' && $av->availableCount(3,'2026-12-19','2026-12-20')===1,'no show releases calendar');
$rooms->store(formHotel(roomHotel(4,402)));
bookHotel(4,21,22);bookHotel(4,22,23);
checkHotel($av->availableCount(4,'2026-12-21','2026-12-23')===1,'adjacent pending reservations');
$rooms->store(formHotel(roomHotel(5,502)));
bookHotel(5,21,22,6,'confirmed');bookHotel(5,22,23,9,'confirmed');
checkHotel($av->availableCount(5,'2026-12-21','2026-12-23')===0,'no moving during stay');
$coupons = new CouponController();
$code = ['code'=>'FIRST10','discount_type'=>'percent','discount_value'=>10,'min_amount'=>0,'usage_limit'=>1,'per_customer_limit'=>1,'first_booking_only'=>1,'is_active'=>1];
$coupons->store(formHotel($code));
$guest=User::create(['name'=>'Guest2','email'=>'second@example.org','role'=>'customer','password'=>'test-only','is_active'=>true]);
auth()->setUser($guest);
$input = ['room_type_id'=>1,'checkin'=>'2026-12-19','checkout'=>'2026-12-20','adults'=>2,'guest_name'=>'Guest2','guest_email'=>'second@example.org','guest_phone'=>'0901234567','coupon_code'=>'FIRST10'];
$book = new BookingController();
invalidHotel(fn()=>$book->store(formHotel(['room_type_id'=>2]+$input)),'inactive direct booking');
$book->store(formHotel($input));
$order=DB::table('bookings')->latest('id')->first();
$row=DB::table('booking_rooms')->where('booking_id',$order->id)->first();
checkHotel($order->total_amount==900000 && $row->room_id===null,'customer coupon + no assigned number');
invalidHotel(fn()=>$book->store(formHotel($input)),'coupon total limit');
$assign->cancel($order->id,'test');
$book->store(formHotel($input));
$order=DB::table('bookings')->latest('id')->first();
$row=DB::table('booking_rooms')->where('booking_id',$order->id)->first();
checkHotel($order->status==='pending','coupon reuse after cancellation');
$assign->confirm($order->id,[$row->id=>1]);
invalidHotel(fn()=>$assign->move($order->id,$row->id,4),'move to wrong type');
$assign->move($order->id,$row->id,2);
checkHotel(itemHotel('booking_rooms',$row->id)->room_id===2 && itemHotel('booking_rooms',$row->id)->price_per_night==1000000,'move same rate');
auth()->setUser($agent);
$stay=new StayController();
$stay->checkIn($row->id);
checkHotel(itemHotel('rooms',2)->status==='occupied','check-in');
invalidHotel(fn()=>$rooms->update(formHotel(roomHotel(1,302)),'2'),'cannot force available');
invalidHotel(fn()=>$assign->move($order->id,$row->id,1),'cannot move checked-in');
checkHotel($av->availableCount(1,'2026-12-24','2026-12-26')===2,'future vacancy');
DB::table('services')->insert(['name'=>'Coffee','price'=>20000,'unit'=>'cup','is_active'=>1]);
(new ServiceController())->store(formHotel(['service_id'=>1,'stay_record_id'=>1,'quantity'=>2]));
$stay->checkOut(1);
checkHotel(itemHotel('rooms',2)->status==='cleaning' && itemHotel('bookings',$order->id)->status==='checked_out','check-out');
$rooms->update(formHotel(roomHotel(1,302)),'2');
$invoice = new InvoiceController();
$invoice->store(formHotel(['booking_id'=>$order->id]));
checkHotel(itemHotel('invoices',1)?->total_amount==940000,'bill + services + discount');
checkHotel((new CouponService())->usages(1)->count('b.id')===1,'invoice does not double count');
$invoice->storePayment(formHotel(['amount'=>200000,'method'=>'cash']),1);
$dash=(new DashboardController())->index(formHotel(['date'=>'2026-12-19','period'=>'month']));
$d=$dash->getData();
checkHotel($d['totalRevenue']==200000 && $d['outstanding']==740000 && $d['topServices']->first()->qty==2,'dashboard revenue, balance, services');
checkHotel($d['cancelledCount']===1 && $d['noShowCount']===1 && $d['topTypes']->isNotEmpty(),'dashboard events');
$invoice->storePayment(formHotel(['amount'=>740000,'method'=>'cash']),1);
checkHotel(itemHotel('invoices',1)->status==='paid','final payment');
$coupons->store(formHotel(['code'=>'ONCE','usage_limit'=>null,'first_booking_only'=>0]+$code));
[$b2,$l2]=bookHotel(6,19,20,7,'confirmed');
$stay->checkIn($l2);
$stay->checkOut(2);
$invoice->store(formHotel(['booking_id'=>$b2,'coupon_code'=>'ONCE']));
checkHotel(itemHotel('invoices',2)?->total_amount==900000,'coupon at reception');
invalidHotel(fn()=>(new CouponService())->calculate('ONCE',1000000,2),'per-customer limit');
$coupons->store(formHotel(['code'=>'FIRST','usage_limit'=>null]+$code));
invalidHotel(fn()=>(new CouponService())->calculate('FIRST',1000000,2),'first booking restriction');
auth()->setUser($admin);
foreach ([$dash,$staff->index(formHotel()),$staff->edit(3),$staff->create(),$types->index(formHotel()),$types->create(),$types->edit('1'),$rooms->create(),$coupons->index(formHotel()),$coupons->create(),$coupons->edit(App\Models\Coupon::find(1)),(new App\Http\Controllers\Admin\BookingController())->show('1'),(new App\Http\Controllers\Receptionist\BookingController())->show(1)] as $view) {
    checkHotel(strlen($view->render())>100,$view->name());
}

$amenities = new App\Http\Controllers\Admin\AmenityController();
$amenities->store(formHotel(['name'=>'Coffee machine','icon'=>'bi bi-cup-hot','room_types'=>[1,3]]));
checkHotel(RoomType::find(1)->amenities->count()===1 && RoomType::find(3)->amenities->count()===1,'amenity multiple types');
$amenities->destroy(1);
checkHotel(itemHotel('amenities',1)!==null,'used amenity protected');
$types->update(formHotel($base+['links_present'=>1]),'1');
checkHotel(RoomType::find(1)->amenities->isEmpty() && RoomType::find(3)->amenities->count()===1,'detach only selected type');
$types->update(formHotel($base+['amenities'=>[1]]),'1');
checkHotel(str_contains($customerRooms->show(formHotel(), RoomType::find(1))->render(),'Coffee machine'),'customer linked amenities');
checkHotel(RoomType::find(1)->images()->where('is_primary',1)->value('id')===$cover->id,'preserve cover during amenity edit');
invalidHotel(fn()=>$types->update(formHotel($base,['images'=>[UploadedFile::fake()->createWithContent('fake.jpg','plain text')]]),'1'),'invalid photo rejected');
invalidHotel(fn()=>$rooms->update(formHotel(roomHotel(2,201,'maintenance')),'3'),'maintenance confirmed blocked');
checkHotel($av->availableCount(1,'2026-12-19','2026-12-20')===2,'cleaning finished by admin');
$assign->cancel(1,'Đơn thử nghiệm');
$rooms->update(formHotel(roomHotel(2,201,'maintenance')),'3');
checkHotel($av->availableCount(2,'2026-12-21','2026-12-24')===0,'maintenance excludes future dates');
$rooms->update(formHotel(roomHotel(2,201,'available')),'3');
checkHotel($av->availableCount(2,'2026-12-21','2026-12-24')===1,'restored to available');
checkHotel((new DashboardController())->index(formHotel(['period'=>'week','date'=>'2026-12-19']))->getData()['totalRevenue']==940000,'week total paid');
auth()->setUser($agent);
checkHotel(str_contains($stay->index()->render(),'Đã dọn xong'),'cleaning queue');
$stay->cleaned(7);
checkHotel(itemHotel('rooms',7)->status==='available','reception marks cleaned');
invalidHotel(fn()=>$stay->cleaned(7),'reject duplicate cleaning');
echo "ALL PASSED\n";
