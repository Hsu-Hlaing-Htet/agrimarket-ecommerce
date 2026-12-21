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
            'အောင်အောင်', 'စုစု', 'သီရိဝင်း', 'ကျော်မင်း', 'မေမြတ်နိုး', 'ထက်ထက်',
            'နန္ဒာဦး', 'ဝေဖြိုး', 'ခင်သဇင်', 'ဇင်မာလှိုင်', 'အောင်ထွန်း', 'မိုးမိုး',
            'သက်ထား', 'ပြည့်ဖြိုး', 'အိအိခိုင်', 'မင်းမင်း', 'နှင်းနွယ်', 'ယုယု',
            'ခိုင်ဝင်း', 'နိုင်လင်း', 'မြတ်နိုး', 'ဆုမြတ်', 'ဇော်ဇော်', 'ယမင်း',
            'ဖူးပွင့်', 'နေမျိုး', 'လှလှ', 'အေးချမ်း', 'ထွန်းထွန်း', 'ပိုးအိ',
        ];

        $inquiries = [
            ['Tomato availability', 'Are fresh tomatoes available this week from farmers near Hlaing?'],
            ['Farmer registration', 'I grow vegetables near Yangon. Which details are needed to register as a farmer?'],
            ['KYC document review', 'I submitted my farmer verification documents. How can I check the current review status?'],
            ['Online payment question', 'My order shows a pending payment. When will the online payment status update?'],
            ['Delivery delay', 'My vegetable order has been in transit longer than expected. Where can I check its status?'],
            ['Account assistance', 'I cannot access my customer account after changing my email address.'],
            ['Rice stock', 'Is rice currently available in kilogram quantities from local farmers?'],
            ['Separate farmer checkout', 'I have products from two farmers in my cart. Will each farmer have a separate checkout?'],
            ['Cash on delivery', 'Can I pay for my order in cash when the delivery arrives?'],
            ['Product information', 'Where can I read more about the origin of a listed sesame product?'],
            ['ခရမ်းချဉ်သီး ရရှိနိုင်မှု', 'လှိုင်မြို့နယ်အတွက် လတ်ဆတ်တဲ့ ခရမ်းချဉ်သီးတွေ ဒီအပတ်မှာ ဝယ်ယူလို့ ရနိုင်ပါသလား။'],
            ['တောင်သူအကောင့်ဖွင့်ခြင်း', 'တောင်သူအဖြစ် စာရင်းသွင်းလိုပါတယ်။ လယ်ယာအချက်အလက်တွေ ဘာတွေ လိုအပ်ပါသလဲ။'],
            ['KYC စစ်ဆေးမှု', 'KYC စာရွက်စာတမ်းတွေ တင်ထားပြီးပါပြီ။ စစ်ဆေးနေတဲ့ အခြေအနေကို ဘယ်မှာ ကြည့်နိုင်မလဲ။'],
            ['ငွေပေးချေမှုအခြေအနေ', 'အွန်လိုင်းငွေပေးချေမှု အခြေအနေ မပြောင်းသေးလို့ စစ်ဆေးပေးနိုင်ပါသလား။'],
            ['ပို့ဆောင်မှု နောက်ကျခြင်း', 'မှာထားတဲ့ ဟင်းသီးဟင်းရွက်တွေ ပို့ဆောင်နေဆဲဖြစ်ပါတယ်။ လက်ရှိအခြေအနေကို သိချင်ပါတယ်။'],
            ['အကောင့်ဝင်ရန် အကူအညီ', 'အီးမေးလ် ပြောင်းပြီးနောက် အကောင့်ဝင်လို့ မရတော့ပါ။ ဘယ်လို ဆက်လုပ်ရမလဲ။'],
            ['ပဲမျိုးစုံအကြောင်း', 'မတ်ပဲနဲ့ ပဲစင်းငုံကို တောင်သူတစ်ဦးတည်းဆီက ဝယ်ယူလို့ ရနိုင်ပါသလား။'],
            ['အမှာစာအသေးစိတ်', 'အမှာစာတင်ပြီးနောက် ပို့ဆောင်ခနဲ့ စုစုပေါင်းငွေကို ဘယ်မှာ ပြန်ကြည့်နိုင်မလဲ။'],
            ['ငွေသားဖြင့် ပေးချေခြင်း', 'ပစ္စည်းရောက်မှ ငွေသားနဲ့ ပေးချေလိုပါတယ်။ ရွေးချယ်နိုင်သေးပါသလား။'],
            ['ဆက်သွယ်ရန် မေးခွန်း', 'AgriMarket မှာ ရောင်းချနေတဲ့ ဒေသထွက် သီးနှံတွေကို ပိုမိုသိချင်ပါတယ်။'],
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

        foreach ($inquiries as $index => [$subject, $message]) {
            $number = $index + 1;
            $submittedAt = $now->copy()->subDays($daysAgo[$index])
                ->subHours(1 + ($index * 7) % 18)->subMinutes(($index * 13) % 60);
            $readAt = $number % 5 < 3
                ? $submittedAt->copy()->addMinutes(25 + ($index * 17) % 300)->min($now)
                : null;

            $rows[] = [
                'user_id' => null,
                'name' => $names[$index],
                'email' => sprintf('visitor%02d@example.test', $number),
                'phone' => sprintf('+959000%06d', $number),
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
                ContactMessage::unguarded(fn () => ContactMessage::firstOrCreate(
                    ['submission_token' => $row['submission_token']],
                    $row,
                ));
            }
        });
    }
}
