<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\LandingProductImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schema;

final class AiAssistantKnowledge
{
    public function resolve(Request $request, string $message, array $history, string $locale): array
    {
        $text = $this->normalizeQuestion($message);
        $previousMessage = collect($history)->reverse()->first(fn ($item) => ($item['role'] ?? '') === 'user');
        $previous = $this->normalizeQuestion((string) ($previousMessage['content'] ?? ''));
        if (preg_match('/\b(?:live gps|map tracking|free delivery|same.day delivery|partial refund|wallet|cashback|withdrawal)\b/iu', $text)) {
            return $this->fallback($locale);
        }
        if ($this->isPersonalOrderQuestion($text)) {
            return $this->orders($request, $text, $locale);
        }

        $continueProduct = $this->isFollowUp($text) && $this->isProductQuestion($previous)
            && ! $this->hasProductSubject($text);
        if ($this->isProductQuestion($text) || $continueProduct) {
            // Carry a product name into a short follow-up, but let the newest budget take precedence.
            $productQuestion = $continueProduct ? $text.' '.$previous : $text;
            $categories = Schema::hasTable('categories')
                ? Category::query()->where('status', Category::STATUS_ACTIVE)->get(['id', 'name'])
                : collect();
            $category = $categories->first(fn ($item) => str_contains($productQuestion, mb_strtolower($item->name)));
            if (! $category) {
                foreach (['ဟင်းသီးဟင်းရွက်' => 'vegetables', 'သစ်သီး' => 'fruits', 'ပဲ' => 'beans & pulses', 'ဆန်' => 'grains', 'အမွှေးအကြိုင်' => 'spices'] as $word => $name) {
                    if (! str_contains($productQuestion, $word)) continue;
                    $category = $categories->first(fn ($item) => mb_strtolower($item->name) === $name);
                    if ($category) break;
                }
            }
            return $this->products($productQuestion, $category, $locale);
        }

        $faqGroup = $this->faqGroup($text, $previous);
        if ($faqGroup !== null) {
            // FAQs live in resources/data rather than config, so use the same file as the public page.
            $items = (require resource_path('data/faqs.php'))[$faqGroup]['questions'] ?? [];
            $matched = $this->narrowFaqs($faqGroup, $text, $items);
            $items = $matched === [] && $this->isFollowUp($text)
                ? $this->narrowFaqs($faqGroup, $previous, $items) : $matched;
            return ['type' => 'faq', 'topic' => $faqGroup, 'facts' => array_slice($items, 0, 5), 'links' => [
                ['label' => $this->label('Frequently Asked Questions', $locale), 'url' => route('faq')],
                ['label' => $this->label('Contact Support', $locale), 'url' => route('contact')],
            ]];
        }

        return $this->fallback($locale);
    }

    private function fallback(string $locale): array
    {
        return ['type' => 'fallback', 'reply' => $this->label('I can help with AgriMarket products, orders, payments, delivery, and farmer registration. Please contact support for other questions.', $locale),
            'links' => [['label' => $this->label('Contact Support', $locale), 'url' => route('contact')]]];
    }

    public function isMyanglish(string $message): bool
    {
        return (bool) preg_match('/\b(?:bal\s*lo|shi\s*(?:lar|la)|kyun|nga|zay|lote|kyi|poh|phoe|hmar\s*sa|taung\s*thu|ngway\s*(?:pay|pyan\s*an)|lat\s*kyan|sa\s*yin\s*thwin|po\s*saung)\b/iu', $message);
    }

    private function normalizeQuestion(string $message): string
    {
        $text = mb_strtolower(trim($message));
        foreach ([
            '/\bhmar\s*sa\b/iu' => 'order', '/\ba\s*chay\s*a\s*nay\b/iu' => 'status',
            '/\btaung\s*thu\b/iu' => 'farmer', '/\bngway\s*pay\b/iu' => 'payment',
            '/\bngway\s*pyan\s*an\b/iu' => 'refund', '/\blat\s*kyan\b/iu' => 'stock',
            '/\bsa\s*yin\s*thwin\b/iu' => 'register', '/\bpo\s*saung\b/iu' => 'delivery',
            '/\bbal\s*lo\b/iu' => 'how', '/\b(?:nga|kyun)\b/iu' => 'my',
            '/\bzay\b/iu' => 'price', '/\bshi\s*(?:lar|la)\b/iu' => 'available',
            '/\bkyi\b/iu' => 'check', '/\b(?:poh|phoe)\b/iu' => 'delivery',
            '/\blote\b/iu' => 'do', '/\b(?:kyat|khat)\b/iu' => 'mmk',
        ] as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text);
        }
        return $text;
    }

    private function isFollowUp(string $text): bool
    {
        return (bool) preg_match('/^(?:and|what about|how about|does it|is it|that|those|also|ဒါဆို|နောက်ထပ်)\b/iu', $text)
            || (bool) preg_match('/\b(?:price|available|stock|under|below|budget)\b/iu', $text)
                && ! preg_match('/\b(?:product|products|crop|crops|vegetable|fruit|bean|rice|tomato|potato|mango)\b/iu', $text);
    }

    private function hasProductSubject(string $text): bool
    {
        return (bool) preg_match('/\b(?:product|products|crop|crops|vegetable|vegetables|fruit|fruits|bean|beans|grain|grains|spice|spices|tomato|potato|mango|onion|cabbage|carrot|corn|chilli|chili|pepper|sesame|rice)\b|ကုန်ပစ္စည်း|သီးနှံ|ဟင်းသီးဟင်းရွက်|သစ်သီး|ပဲ|ဆန်/iu', $text);
    }

    private function isPersonalOrderQuestion(string $text): bool
    {
        if (str_contains($text, 'how do i place')) return false;
        return (bool) preg_match('/(?:\b(?:show|find|track|check|where|view)\b|ကြည့်|စစ်|ဘယ်မှာ).{0,40}(?:\b(?:my|mine)\b|ကျွန်ုပ်|ကျွန်တော်|ကျွန်မ|ငါ့).{0,25}(?:orders?|အမှာစာ)|(?:\b(?:my|mine)\b|ကျွန်ုပ်|ကျွန်တော်|ကျွန်မ|ငါ့).{0,35}(?:orders?|အမှာစာ).{0,25}(?:status|history|progress|အခြေအနေ|မှတ်တမ်း)|(?:orders?|အမှာစာ).{0,25}(?:status|history|#\s*\d+|အခြေအနေ|မှတ်တမ်း)|^(?:my|mine)\s+orders?\b/iu', $text);
    }

    private function isProductQuestion(string $text): bool
    {
        return $this->hasProductSubject($text)
            || (bool) preg_match('/\b(?:stock|budget|recommend)\b|လက်ကျန်|ဈေးနှုန်း|အောက်|မကျော်/iu', $text)
            || (str_contains($text, 'price') && ! preg_match('/delivery|shipping|fee|payment/iu', $text))
            || (bool) preg_match('/\b(?:under|below)\s*[0-9]/iu', $text);
    }

    private function faqGroup(string $text, string $previous): ?string
    {
        if (preg_match('/\b(?:ready|pickup|in transit)\b/iu', $text)) return 'delivery';
        if (preg_match('/(?:more than one|multiple|different).{0,35}farmer|farmer.{0,35}(?:checkout|cart)/iu', $text)) return 'general';
        if (preg_match('/\b(?:buy|purchase|cart|checkout|shop)\b/iu', $text)
            && ! preg_match('/refund|cancel|payment|pay|cod|fee|total|ငွေ|ပြန်အမ်း/iu', $text)) return 'customers';
        $patterns = [
            'payments' => '/refund|cancel|payment|pay|cod|cash on delivery|total|fee|ငွေ|ပြန်အမ်း|ပယ်ဖျက်|စုစုပေါင်း/iu',
            'delivery' => '/deliver|shipping|township|address|ပို့ဆောင်|မြို့နယ်|လိပ်စာ/iu',
            'farmers' => '/farmer|farm|sell|selling|accept|packing|kyc|verification|document|nrc|တောင်သူ|စိုက်ပျိုး|ရောင်း|လက်ခံ|အတည်ပြု|စာရွက်စာတမ်း/iu',
            'customers' => '/shop|cart|checkout|register|account|order|ဝယ်|ခြင်းတောင်း|ငွေရှင်း|အကောင့်|အမှာစာ/iu',
            'general' => '/agrimarket|marketplace|currency|mmk|kg|စျေးကွက်|ကျပ်|ကီလို/iu',
        ];
        foreach ($patterns as $group => $pattern) {
            if (preg_match($pattern, $text)) return $group;
        }
        if ($this->isFollowUp($text)) {
            foreach ($patterns as $group => $pattern) {
                if (preg_match($pattern, $previous)) return $group;
            }
        }
        return null;
    }

    private function narrowFaqs(string $group, string $text, array $items): array
    {
        $specific = match ($group) {
            'general' => [
                '/more than one|multiple|different.*farmer/iu' => 'more than one farmer',
                '/currency|unit|mmk|kg|ကျပ်|ကီလို/iu' => 'currency',
                '/agrimarket|marketplace|စျေးကွက်/iu' => 'What is AgriMarket?',
            ],
            'payments' => [
                '/refund|cancel|ပြန်အမ်း|ပယ်ဖျက်/iu' => 'cancelled',
                '/total|fee|subtotal|စုစုပေါင်း|ပို့ဆောင်ခ/iu' => 'total',
                '/when|အချိန်/iu' => 'When do I pay?',
                '/how.*pay|method|နည်းလမ်း/iu' => 'How can I pay?',
                '/payment|pay|cod/iu' => 'How can I pay?',
            ],
            'delivery' => [
                '/township|area|yangon|region|မြို့နယ်|ဒေသ|ရန်ကုန်/iu' => 'areas',
                '/address|လိပ်စာ/iu' => 'address',
                '/progress|track|အခြေအနေ|တိုးတက်မှု/iu' => 'progress',
                '/ready|pickup|in transit/iu' => 'after my order is Ready',
                '/how|process|work|ဘယ်လို/iu' => 'after my order is Ready',
                '/delivery|deliver|shipping|ပို့ဆောင်/iu' => 'after my order is Ready',
            ],
            'farmers' => [
                '/document|nrc|pdf|စာရွက်စာတမ်း|မှတ်ပုံတင်/iu' => 'document',
                '/sell|selling|ရောင်း/iu' => 'sell',
                '/accept|လက်ခံ/iu' => 'accept',
                '/register|kyc|verification|အတည်ပြု/iu' => 'register',
                '/become|join|farmer|farm|တောင်သူ/iu' => 'register',
            ],
            'customers' => [
                '/progress|status|track|အခြေအနေ/iu' => 'order progress',
                '/cart|ခြင်းတောင်း/iu' => 'reserve stock',
                '/register|account|အကောင့်/iu' => 'register',
                '/buy|purchase|shop|checkout|order|ဝယ်|ငွေရှင်း|အမှာစာ/iu' => 'account to order',
            ],
            default => [],
        };
        foreach ($specific as $pattern => $questionPart) {
            if (! preg_match($pattern, $text)) continue;
            $matches = array_values(array_filter($items, fn ($item) => str_contains(mb_strtolower($item['question']), mb_strtolower($questionPart))));
            if ($matches) return $matches;
        }
        return [];
    }

    private function products(string $text, ?Category $category, string $locale): array
    {
        if (! Schema::hasTable('products') || ! Schema::hasTable('kyc_submissions')) {
            return ['type' => 'products', 'reply' => $this->label('No matching products are currently available.', $locale), 'products' => []];
        }
        $budget = null;
        if (preg_match('/(?:under|below|less than|max(?:imum)?|budget|အောက်|မကျော်)\s*([0-9၀-၉][0-9၀-၉,]*)|([0-9၀-၉][0-9၀-၉,]*)\s*(?:mmk|ကျပ်)/iu', $text, $match)) {
            $digits = strtr(($match[1] ?? '') ?: ($match[2] ?? ''), ['၀'=>'0','၁'=>'1','၂'=>'2','၃'=>'3','၄'=>'4','၅'=>'5','၆'=>'6','၇'=>'7','၈'=>'8','၉'=>'9']);
            $budget = (int) str_replace(',', '', $digits);
        }
        $reservedSql = Schema::hasTable('orders') && Schema::hasTable('order_items')
            ? "COALESCE((SELECT SUM(i.quantity_kg) FROM order_items i JOIN orders o ON o.id = i.order_id WHERE i.product_id = products.id AND o.status = 'PENDING'), 0)"
            : '0';
        $query = Product::query()->publiclyVisible()->with('images')
            ->select('products.id', 'products.name', 'products.slug', 'products.price_mmk_per_kg', 'products.stock_kg')
            ->selectRaw("{$reservedSql} as reserved_kg")
            ->whereRaw("products.stock_kg - {$reservedSql} >= 0.25");
        if ($category) $query->where('category_id', $category->id);
        if (! $category) {
            preg_match_all('/\b[a-z]{3,}\b/u', $text, $words);
            $stop = ['what','which','where','show','find','need','want','have','your','the','are','available','current','local','products','product','crops','crop','under','below','than','maximum','budget','recommend','please','with','price','prices','mmk','stock','for','per','kilogram','how','about','does','this','that','also','can','you','any','do','my','it','is'];
            $terms = collect($words[0])->reject(fn ($word) => in_array($word, $stop, true))
                ->map(function ($word) {
                    if (str_ends_with($word, 'oes')) return substr($word, 0, -2);
                    if (str_ends_with($word, 'ies')) return substr($word, 0, -3).'y';
                    return str_ends_with($word, 's') && strlen($word) > 4 ? substr($word, 0, -1) : $word;
                })->unique()->take(3)->all();
            if ($terms) $query->where(fn ($search) => collect($terms)->each(fn ($term) => $search->orWhere('products.name', 'like', '%'.$term.'%')));
        }
        if ($budget !== null) $query->where('price_mmk_per_kg', '<=', $budget);
        $products = $query->orderBy('price_mmk_per_kg')->orderBy('products.id')->limit(4)->get()
            ->map(fn (Product $product) => [
                'name' => $product->name,
                'image' => LandingProductImages::resolve($product)['main'],
                'price' => number_format((int) $product->price_mmk_per_kg).' MMK / kg',
                'availability' => bcsub((string) $product->stock_kg, (string) $product->reserved_kg, 2).' kg '.$this->label('available', $locale),
                'url' => route('products.show', $product->slug),
            ])->all();
        return ['type' => 'products', 'reply' => $products
            ? $this->label('These currently available products match your request. Prices are per kilogram and may change before checkout.', $locale)
            : $this->label('No matching products are currently available.', $locale),
            'products' => $products, 'links' => [['label' => $this->label('Shop', $locale), 'url' => route('marketplace')]]];
    }

    private function orders(Request $request, string $text, string $locale): array
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(User::ROLE_CUSTOMER) || $user->account_status !== User::STATUS_ACTIVE || ! $user->hasVerifiedEmail()) {
            return ['type' => 'orders', 'reply' => $this->label('Sign in to a verified customer account to view your orders.', $locale),
                'links' => [['label' => $this->label('Sign in', $locale), 'url' => route('login')]]];
        }
        if (! Schema::hasTable('orders')) return ['type' => 'orders', 'reply' => $this->label('Order information is currently unavailable.', $locale)];
        $query = Order::query()->where('customer_id', $user->id)->select(['id', 'status', 'created_at']);
        if (preg_match('/(?:#|order\s+)(\d{1,10})/iu', $text, $match)) $query->where('id', (int) $match[1]);
        $orders = $query->latest('id')->limit(3)->get()->map(fn (Order $order) => [
            'number' => '#'.$order->id,
            'status' => $this->label(match ($order->status) {
                'READY_FOR_PICKUP' => 'Ready', 'DELIVERY_FAILED' => 'Failed', 'PACKING' => 'Preparing',
                default => ucfirst(strtolower(str_replace('_', ' ', $order->status))),
            }, $locale),
            'url' => route('customer.orders.show', $order),
        ])->all();
        return ['type' => 'orders', 'reply' => $orders
            ? $this->label('Here are your latest recorded order statuses.', $locale)
            : $this->label('No matching orders were found in your account.', $locale),
            'orders' => $orders, 'private' => true,
            'links' => [['label' => $this->label('View all orders', $locale), 'url' => route('customer.orders.index')]]];
    }

    private function label(string $key, string $locale): string
    {
        return Lang::get($key, [], $locale);
    }
}
