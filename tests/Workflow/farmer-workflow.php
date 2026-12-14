<?php
/** Development-only integration checks. Every database mutation is rolled back. */
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment('local') || config('database.default') !== 'mysql') throw new RuntimeException('Run only against local development MySQL.');
use App\Models\User;
use App\Services\FarmerSubmissionService;
use App\Services\FarmerReviewService;
use App\Support\FarmerRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\UploadedFile;

$checks = 0;
$failure = null;
view()->share('errors', new Illuminate\Support\ViewErrorBag());
function check($condition, $label) { global $checks; if (! $condition) throw new RuntimeException($label); $checks++; echo "PASS $label\n"; }
function denied(callable $call, $label) { try { $call(); } catch (Illuminate\Validation\ValidationException|Symfony\Component\HttpKernel\Exception\HttpException $e) { check(true, $label); return; } throw new RuntimeException("Not denied: $label"); }
$paths = [];
$imagePath = tempnam(sys_get_temp_dir(), 'farm-image-');
$image = imagecreatetruecolor(20, 20); imagepng($image, $imagePath); imagedestroy($image);
$temporary = tempnam(sys_get_temp_dir(), 'kyc-test-');
file_put_contents($temporary, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
DB::beginTransaction();
try {
    $makeUser = function ($role) {
        $user = new User();
        $user->forceFill(['first_name' => 'Workflow', 'last_name' => 'Check', 'email' => bin2hex(random_bytes(12)).'@example.test', 'phone' => '+959000000001', 'address' => 'Test address', 'township' => 'Kamayut', 'password' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT), 'role' => $role, 'account_status' => 'ACTIVE', 'selling_enabled' => $role === 'FARMER' ? false : null, 'is_online' => null])->save();
        return $user;
    };
    $admin = $makeUser('ADMIN'); $farmer = $makeUser('FARMER'); $other = $makeUser('CUSTOMER');
    $farm = ['farm_name' => 'Workflow Farm', 'state_region' => 'MMR013', 'township' => 'MMR013001', 'farm_address' => 'Test farm address', 'farm_size_acres' => '1.2500', 'farm_type' => 'Crop farm', 'main_products' => ['Rice', 'Vegetables']];
    $data = ['farm' => $farm, 'nrc_number' => '10/ThaHtaNa(N)000017', 'nrc_document' => new UploadedFile($temporary, 'nrc.pdf', 'application/pdf', null, true)];
    $data['farm_photo'] = new UploadedFile($imagePath, 'farm.png', 'image/png', null, true);
    $validator = Validator::make($data, FarmerRegistration::rules('MMR013'));
    check(! $validator->fails(), 'valid registration fields and PDF');
    $bad = $data; $bad['farm']['township'] = 'MMR001001';
    check(Validator::make($bad, FarmerRegistration::rules('MMR013'))->fails(), 'reject cross-region township');
    $bad = $data; $bad['farm']['farm_size_acres'] = 0;
    check(Validator::make($bad, FarmerRegistration::rules('MMR013'))->fails(), 'reject zero acreage');
    $bad = $data; unset($bad['nrc_document']);
    check(Validator::make($bad, FarmerRegistration::rules('MMR013'))->fails(), 'require NRC PDF');
    $bad = $data; $bad['farm']['main_products'] = [];
    check(Validator::make($bad, FarmerRegistration::rules('MMR013'))->fails(), 'require products');
    $submit = app(FarmerSubmissionService::class); $review = app(FarmerReviewService::class);
    $first = $submit->submit($farmer, $data); $paths[] = $first->document_path; $paths[] = $first->farm_photo_path;
    $review->accountAction($admin, $farmer, 'ban', 'ACTIVE', 'Pending review');
    $review->accountAction($admin, $farmer, 'unban', 'BANNED', null);
    check($farmer->fresh()->isActive() && ! $farmer->fresh()->canSell(), 'pending account unban keeps KYC restrictions');
    $farmer->refresh();
    check($first->status === 'PENDING' && ! $farmer->fresh()->canSell(), 'new farmer is pending and cannot sell');
    check(Storage::disk('local')->exists($first->document_path), 'document stored privately');
    check(Storage::disk('local')->exists($first->farm_photo_path), 'optional farm photo stored privately');
    check(DB::table('kyc_submissions')->where('id', $first->id)->value('nrc_number') !== $data['nrc_number'], 'NRC encrypted at rest');
    denied(fn () => $submit->submit($farmer, $data), 'prevent duplicate pending submission');
    denied(fn () => $review->review($other, $farmer, $first->id, 'APPROVED', null), 'deny non-admin review');
    denied(fn () => $review->review($admin, $farmer, $first->id, 'REJECTED', ''), 'reject requires reason');
    $review->review($admin, $farmer, $first->id, 'REJECTED', 'Please provide a readable PDF.');
    check($first->fresh()->reviewed_by === $admin->id && $first->fresh()->reviewed_at !== null, 'reviewer and timestamp saved');
    $second = $submit->submit($farmer, $data); $paths[] = $second->document_path; $paths[] = $second->farm_photo_path;
    check($second->status === 'PENDING' && $first->fresh()->status === 'REJECTED' && $farmer->kycSubmissions()->count() === 2, 'resubmit retains rejected history');
    denied(fn () => $review->review($admin, $farmer, $first->id, 'APPROVED', null), 'deny stale review');
    $farmer->account_status = 'BANNED'; $farmer->save();
    $review->review($admin, $farmer, $second->id, 'APPROVED', null);
    check($farmer->fresh()->account_status === 'BANNED' && ! $farmer->fresh()->canSell(), 'approval preserves existing ban');
    $review->accountAction($admin, $farmer, 'unban', 'BANNED', null);
    check($farmer->fresh()->canSell(), 'unban restores approved eligible farmer access');
    denied(fn () => $review->accountAction($admin, $farmer, 'suspend', 'ACTIVE', 'Legacy'), 'legacy suspension rejected');
    denied(fn () => $review->accountAction($admin, $farmer, 'ban', 'ACTIVE', null), 'ban requires reason');
    $review->accountAction($admin, $farmer, 'ban', 'ACTIVE', 'Confirmed violation');
    check(! $farmer->fresh()->canSell(), 'ban blocks selling');
    denied(fn () => $review->accountAction($admin, $farmer, 'reactivate', 'BANNED', null), 'ban cannot be bypassed through reactivate');
    check($farmer->farmerAccountActions()->count() === 4, 'account history preserves all transitions');
    check(User::whereKey($farmer->id)->count() === 1, 'review never duplicates account');

    // Render the real controller views under authenticated role context.
    Illuminate\Support\Facades\Auth::setUser($admin);
    $request = Illuminate\Http\Request::create('/admin/farmers?tab=verified&search=Workflow%20Farm');
    $request->setUserResolver(fn () => $admin);
    $app->instance('request', $request);
    $html = app(App\Http\Controllers\Admin\FarmerController::class)->index($request)->render();
    check(str_contains($html, 'Workflow Farm') && str_contains($html, 'Banned'), 'verified list includes banned approved farmer');
    $detail = app(App\Http\Controllers\Admin\FarmerController::class)->show($request, $farmer->fresh())->render();
    check(str_contains($detail, 'Farm Information') && str_contains($detail, 'Please provide a readable PDF.'), 'detail renders farm and preserved review history');
    denied(fn () => app(App\Http\Controllers\Admin\FarmerController::class)->document($request, $other, $second, 'nrc'), 'document ownership binding');
    $preview = app(App\Http\Controllers\Admin\FarmerController::class)->document($request, $farmer, $second, 'photo');
    check($preview->headers->get('Content-Type') === 'image/png', 'authorized photo preview');
    $request->setUserResolver(fn () => $other);
    denied(fn () => app(App\Http\Controllers\Admin\FarmerController::class)->document($request, $farmer, $second, 'nrc'), 'private document denies non-admin');
    // Exercise list ordering, search, status filtering and pagination with rollback-only records.
    for ($i = 0; $i < 17; $i++) {
        $probe = $makeUser('FARMER');
        $probe->first_name = 'PaginationProbe'; $probe->save();
        $probe->farmerProfile()->create($farm);
        $probe->kycSubmissions()->create(['farm_snapshot' => $farm, 'personal_snapshot' => [], 'nrc_number' => $data['nrc_number'], 'document_path' => $first->document_path, 'status' => $i === 0 ? 'REJECTED' : 'PENDING']);
    }
    $request = Illuminate\Http\Request::create('/admin/farmers?tab=new&search=PaginationProbe');
    $request->setUserResolver(fn () => $admin); $app->instance('request', $request);
    $listing = app(App\Http\Controllers\Admin\FarmerController::class)->index($request)->getData();
    check($listing['farmers']->total() === 17 && $listing['farmers']->count() === 15, 'search and pagination');
    check($listing['farmers']->first()->latestKycSubmission->status === 'PENDING', 'pending applications prioritized');
    $request = Illuminate\Http\Request::create('/admin/farmers?tab=new&search=PaginationProbe&status=REJECTED');
    $request->setUserResolver(fn () => $admin); $app->instance('request', $request);
    $listing = app(App\Http\Controllers\Admin\FarmerController::class)->index($request)->getData();
    check($listing['farmers']->total() === 1, 'application status filter');
    $customerData = ['first_name' => 'Customer', 'email' => 'validation@example.test', 'phone' => '+959000000001', 'address' => 'Address', 'township' => 'Kamayut', 'role' => 'CUSTOMER', 'password' => 'ValidPassword123', 'password_confirmation' => 'ValidPassword123'];
    $registrationRequest = App\Http\Requests\Auth\RegisterRequest::create('/register', 'POST', $customerData);
    check(! Validator::make($customerData, $registrationRequest->rules())->fails(), 'customer registration does not require farm data');
    $bad = $data; $bad['farm_photo'] = new UploadedFile($temporary, 'fake.jpg', 'image/jpeg', null, true);
    check(Validator::make($bad, FarmerRegistration::rules('MMR013'))->fails(), 'reject disguised non-image upload');
    $large = tempnam(sys_get_temp_dir(), 'kyc-large-');
    try {
        file_put_contents($large, "%PDF-1.4\n".str_repeat('x', 5 * 1024 * 1024));
        $bad = $data; $bad['nrc_document'] = new UploadedFile($large, 'large.pdf', 'application/pdf', null, true);
        check(Validator::make($bad, FarmerRegistration::rules('MMR013'))->fails(), 'reject oversized PDF');
    } finally { unlink($large); }
    $farmer->refresh(); $farmer->account_status = 'ACTIVE'; $farmer->selling_enabled = false; $farmer->save();
    check(! $farmer->fresh()->canSell(), 'selling permission remains mandatory');
    $request->setUserResolver(fn () => $farmer->fresh());
    denied(fn () => app(App\Http\Middleware\EnsureFarmerCanSell::class)->handle($request, fn () => response('ok')), 'selling middleware denies ineligible farmer');
    $farmer->selling_enabled = true; $farmer->save();
    check(app(App\Http\Middleware\EnsureFarmerCanSell::class)->handle($request, fn () => response('ok'))->getStatusCode() === 200, 'selling middleware allows eligible farmer');
    denied(fn () => $review->accountAction($admin, $farmer, 'ban', 'BANNED', 'Stale request'), 'account action rejects stale status');
    echo "Completed $checks checks. Database changes will be rolled back.\n";
} catch (Throwable $error) {
    $failure = $error;
} finally {
    DB::rollBack();
    Storage::disk('local')->delete($paths);
    unlink($temporary);
    unlink($imagePath);
}

if ($failure) { fwrite(STDERR, $failure->getMessage()."\n"); exit(1); }
