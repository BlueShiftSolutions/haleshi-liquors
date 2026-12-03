@php($state = $item->archived_at ? 'Archived' : ($item->published_at === null ? 'Draft' : ($item->published_at->isFuture() ? 'Scheduled' : 'Published')))
<span @class(['admin-badge', 'published' => $state === 'Published', 'archived' => $state === 'Archived'])>{{ $state }}</span>
