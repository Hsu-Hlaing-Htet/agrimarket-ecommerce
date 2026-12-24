<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Support\NameSearch;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ContactInquiryController extends Controller
{
    private const SORTS = [
        'name' => 'name',
        'email' => 'email',
        'phone' => 'phone',
        'subject' => 'subject',
        'status' => 'read_at',
        'date' => 'created_at',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['unread', 'read'])],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in([15, 30, 50])],
        ]);

        $query = ContactMessage::query();
        $search = NameSearch::normalize($filters['search'] ?? '');
        if ($search !== '') {
            $term = '%'.addcslashes($search, '\\%_').'%';
            $query->where(function ($matches) use ($search, $term): void {
                NameSearch::orWhere($matches, ['contact_messages.name'], $search);
                $matches->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('subject', 'like', $term)
                    ->orWhere('message', 'like', $term);
            });
        }
        if (($filters['status'] ?? null) === 'unread') $query->whereNull('read_at');
        if (($filters['status'] ?? null) === 'read') $query->whereNotNull('read_at');

        $sort = $filters['sort'] ?? 'date';
        $direction = $filters['direction'] ?? 'desc';
        $query->orderBy(self::SORTS[$sort], $direction)->orderBy('id', $direction);

        return response()->view('admin.contact-inquiries.index', [
            'inquiries' => $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString(),
            'filters' => $filters,
            'sort' => $sort,
            'direction' => $direction,
            'hasFilters' => $search !== '' || filled($filters['status'] ?? null),
            'listQuery' => $request->only(['search', 'status', 'sort', 'direction', 'per_page', 'page']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, ContactMessage $contactMessage): Response
    {
        ContactMessage::query()->whereKey($contactMessage->id)->whereNull('read_at')->update(['read_at' => now()]);
        $contactMessage->refresh();

        return response()->view('admin.contact-inquiries.show', [
            'inquiry' => $contactMessage,
            'listQuery' => $request->only(['search', 'status', 'sort', 'direction', 'per_page', 'page']),
        ])
            ->header('Cache-Control', 'private, no-store');
    }
}
