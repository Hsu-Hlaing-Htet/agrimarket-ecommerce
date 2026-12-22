<?php

namespace Database\Seeders;

use App\Models\ContactMessage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Ramsey\Uuid\Uuid;
use RuntimeException;

class ContactInquirySeeder extends Seeder
{
    public function run(): void
    {
        DemoAccounts::guard();

        if (! Schema::hasTable('contact_messages')) {
            throw new RuntimeException('Run the approved contact messages migration first.');
        }

        $names = [
            'Aung Aung', 'Su Su', 'Thiri Win', 'Kyaw Min', 'May Myat Noe', 'Htet Htet',
            'Nandar Oo', 'Wai Phyo', 'Khin Thazin', 'Zin Mar Hlaing', 'Aung Htun', 'Moe Moe',
            'Thet Htar', 'Pyae Phyo', 'Ei Ei Khaing', 'Min Min', 'Hnin Nwe', 'Yu Yu',
            'Khine Win', 'Naing Lin', 'Myat Noe', 'Su Myat', 'Zaw Zaw', 'Yamin',
            'Phyu Pwint', 'Nay Myo', 'Hla Hla', 'Aye Chan', 'Tun Tun', 'Poe Ei',
        ];

        $inquiries = [
            ['Tomato availability', 'Are fresh tomatoes available this week from farmers near Hlaing?'],
            ['Farmer registration', 'I grow vegetables near Yangon. Which details are needed to register as a farmer?'],
            ['KYC document review', 'I submitted my farmer verification documents. How can I check the current review status?'],
            ['Online payment confirmation', 'I selected Online Payment at checkout. Where can I confirm that the simulated payment was recorded?'],
            ['Delivery delay', 'My vegetable order has been in transit longer than expected. Where can I check its status?'],
            ['Account assistance', 'I cannot access my customer account after changing my email address.'],
            ['Rice stock', 'Is rice currently available in kilogram quantities from local farmers?'],
            ['Separate farmer checkout', 'I have products from two farmers in my cart. Will each farmer have a separate checkout?'],
            ['Cash on delivery', 'Can I pay for my order in cash when the delivery arrives?'],
            ['Product information', 'Where can I read more about the origin of a listed sesame product?'],
            ['Tomatoes in Hlaing', 'I live in Hlaing and would like to buy tomatoes this weekend. How can I see which farmers currently have stock?'],
            ['Farmer sign-up requirements', 'My family grows cabbage and carrots. What farm information should I prepare before registering?'],
            ['Checking a KYC submission', 'I uploaded my NRC document and farm photo yesterday. Where can I see whether my application is still under review?'],
            ['Payment status after checkout', 'I completed a simulated online payment during checkout, but I am unsure where to view the payment status on my order.'],
            ['Vegetable delivery delay', 'My vegetable order is still marked In Transit. Is there a place to check the latest delivery progress?'],
            ['Sign-in help after email change', 'I changed my email address and now cannot sign in. Do I need to verify the new address first?'],
            ['Buying different pulses', 'Can I buy mung beans and pigeon peas together if both products are listed by the same farmer?'],
            ['Finding my order total', 'Where can I review the product subtotal and delivery fee after placing an order?'],
            ['Cash on Delivery option', 'I would prefer to pay cash after receiving my crops. Can I choose Cash on Delivery at checkout?'],
            ['Local crop selection', 'Which locally grown fruits and vegetables are currently listed on AgriMarket?'],
            ['Mango season', 'Are local mangoes listed at the moment, or should I check again later?'],
            ['Farm profile update', 'I need to update my farm details. Will this affect my current verification status?'],
            ['Verification status', 'My KYC review is still pending. Where will the decision be shown?'],
            ['Payment total', 'Does the checkout total already include the delivery fee?'],
            ['Order progress', 'My order is marked Ready. What is the next delivery stage?'],
            ['Password reset', 'I requested a password reset but cannot find the message. How can I request another link?'],
            ['Sesame availability', 'Is white sesame available from more than one farmer this month?'],
            ['Cart quantities', 'Can I add one quarter kilogram of chilies to my cart?'],
            ['Farmer pickup', 'I have prepared the crops. How do I know when the delivery agent will collect them?'],
            ['General marketplace question', 'Can I browse products before creating a customer account?'],
        ];

        $daysAgo = [0, 0, 1, 1, 2, 3, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 18, 19, 20, 21, 22, 24, 25, 27, 28, 29];
        $now = now();
        $rows = [];
        $emailCounts = [];

        foreach ($inquiries as $index => [$subject, $message]) {
            $number = $index + 1;
            $emailName = preg_replace('/[^a-z]/', '', strtolower($names[$index]));
            $emailCounts[$emailName] = ($emailCounts[$emailName] ?? 0) + 1;
            $email = $emailName.($emailCounts[$emailName] > 1 ? $emailCounts[$emailName] : '').'@gmail.com';
            $submittedAt = $now->copy()->subDays($daysAgo[$index])
                ->subHours(1 + ($index * 7) % 18)->subMinutes(($index * 13) % 60);
            $readAt = $number % 5 < 3
                ? $submittedAt->copy()->addMinutes(25 + ($index * 17) % 300)->min($now)
                : null;

            $rows[] = [
                'user_id' => null,
                'name' => $names[$index],
                'email' => $email,
                'phone' => sprintf('+95 9 000 000 %03d', $number),
                'subject' => $subject,
                'message' => $message,
                'submission_token' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'urn:agrimarket:demo:contact-inquiry:v1:'.$number)->toString(),
                'read_at' => $readAt,
                'created_at' => $submittedAt,
                'updated_at' => $readAt ?? $submittedAt,
            ];
        }

        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                $inquiry = ContactMessage::unguarded(fn () => ContactMessage::firstOrCreate(
                    ['submission_token' => $row['submission_token']],
                    $row,
                ));
                if (! $inquiry->wasRecentlyCreated) {
                    if ($inquiry->user_id !== null) {
                        throw new RuntimeException('A reserved demo inquiry token is linked to a user. No inquiry was changed.');
                    }
                    DB::table('contact_messages')->where('id', $inquiry->id)->update([
                        'name' => $row['name'],
                        'email' => $row['email'],
                        'phone' => $row['phone'],
                        'subject' => $row['subject'],
                        'message' => $row['message'],
                    ]);
                }
            }
        });
    }
}
