<?php

namespace Database\Seeders;

use App\Models\{CustomerFeedback, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, Hash, Schema};
use RuntimeException;

class CustomerFeedbackSeeder extends Seeder
{
    public function run(): void
    {
        DemoAccounts::guard();
        if (!Schema::hasTable('customer_feedback')) throw new RuntimeException('Run the approved customer feedback migration first.');
        $admin = User::where('role', User::ROLE_ADMIN)->where('email', DemoAccounts::email(User::ROLE_ADMIN, 1))->first();
        $comments = [
            'The farmer groups made it clear which shop each part of my purchase came from.',
            'Buying rice and beans in kilogram quantities was easy for our family in Hlaing.',
            'I could review the delivery fee and total before placing my vegetable order.',
            'The farmer details and clear product descriptions helped me compare local crops.',
            'Order progress was easy to follow while I waited for my delivery in Kamayut.',
            'Browsing seasonal vegetables on my phone was straightforward.',
            'The separate checkout for each farmer helped me understand my purchases.',
            'The prices per kilogram were clear. More product descriptions would be helpful.',
            'I appreciated seeing my order information together without searching several pages.',
            'The marketplace was useful for planning our weekly fruit and vegetable shopping.',
        ];
        DB::transaction(function () use ($admin, $comments): void {
            foreach (range(1, 30) as $number) {
                $customer = User::where('role', User::ROLE_CUSTOMER)->where('email', DemoAccounts::email(User::ROLE_CUSTOMER, $number))->first();
                if (!$customer || !Hash::check('p@ssword', $customer->password)) continue;
                $status = ['APPROVED', 'APPROVED', 'APPROVED', 'PENDING', 'REJECTED', 'HIDDEN'][($number - 1) % 6];
                if (!$admin && $status !== 'PENDING') $status = 'PENDING';
                $submitted = now()->subDays(31 - $number)->max($customer->created_at);
                $reviewed = $status !== 'PENDING' ? $submitted->copy()->addHours(2)->max($admin->created_at)->min(now()) : null;
                CustomerFeedback::unguarded(fn () => CustomerFeedback::firstOrCreate(
                    ['demo_key' => 'customer-feedback-v1-'.$number],
                    ['user_id' => $customer->id, 'rating' => 3 + $number % 3,
                        'message' => $comments[($number - 1) % count($comments)],
                        'public_consent' => $number % 5 !== 0, 'status' => $status,
                        'moderated_by' => $reviewed ? $admin->id : null, 'moderated_at' => $reviewed,
                        'created_at' => $submitted, 'updated_at' => $reviewed ?? $submitted]
                ));
            }
        });
    }
}
