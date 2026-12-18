<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $brand }} - Leads</title>
<style>
*{box-sizing:border-box}body{margin:0;font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;background:#f6f7fb;color:#172033;font-size:14px}
.wrap{max-width:1180px;margin:0 auto;padding:32px 20px}.top{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}
.title-wrap{display:flex;align-items:center;gap:10px}.eyebrow{color:#635bff;font-size:11px;text-transform:uppercase;font-weight:800;letter-spacing:.12em;margin:0 0 4px}
h1{font-size:24px;letter-spacing:-.02em;margin:0}.count{font-size:12px;color:#667085;background:#eaecf0;border-radius:999px;padding:5px 9px;font-weight:700}
.back{text-decoration:none;color:#475467;font-size:13px;font-weight:700;border:1px solid #e4e7ec;border-radius:999px;padding:9px 12px;background:#fff}.back:hover{color:#635bff;border-color:#c7d2fe}
.tbl{background:#fff;border:1px solid #eaecf0;border-radius:16px;overflow:auto;box-shadow:0 10px 30px rgba(15,23,42,.06)}
table{border-collapse:collapse;width:100%;min-width:760px}th,td{padding:13px 14px;border-bottom:1px solid #eaecf0;text-align:left;vertical-align:top}th{background:#f9fafb;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#667085}tbody tr:hover{background:#fafaff}
.name{font-weight:750}.mobile{color:#475467}.comments{max-width:260px;color:#667085}.date{white-space:nowrap;color:#667085}
.b{display:inline-block;padding:4px 8px;border-radius:999px;font-size:11px;font-weight:800;text-transform:capitalize}.sent{background:#ecfdf3;color:#067647}.accepted{background:#eef4ff;color:#3538cd}.test{background:#fff7ed;color:#a15c07}.failed{background:#fef3f2;color:#b42318}.pending{background:#eef4ff;color:#3538cd}
.m{color:#667085;font-size:12px;max-width:220px}.empty{text-align:center;padding:48px!important;color:#667085}.pagination{display:flex;justify-content:space-between;margin-top:16px}.pagination a{text-decoration:none;color:#635bff;font-size:13px;font-weight:750}
@media(max-width:640px){
  body{background:#f6f7fb}.wrap{padding:16px 12px calc(16px + env(safe-area-inset-bottom))}
  .top{align-items:flex-start}.title-wrap{display:block}h1{font-size:21px}.count{display:inline-block;margin-top:8px}
  .back{min-height:44px;display:inline-flex;align-items:center;padding:0 11px}
  .tbl{overflow:visible;background:transparent;border:0;box-shadow:none}
  table,tbody{display:block;width:100%;min-width:0}thead{display:none}tbody{display:grid;gap:10px}
  tbody tr{display:block;background:#fff;border:1px solid #eaecf0;border-radius:14px;padding:4px 12px;box-shadow:0 6px 18px rgba(15,23,42,.05)}
  td{display:flex;justify-content:space-between;gap:12px;width:100%;min-height:44px;align-items:center;padding:10px 0;border-bottom:1px solid #f2f4f7}
  td:last-child{border-bottom:0}.name{font-size:15px}.comments{max-width:none}
  td::before{content:attr(data-label);flex:none;width:78px;color:#667085;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
  td:last-child{align-items:flex-start}.date{white-space:normal}.m{max-width:180px;text-align:right}.empty{display:block!important;padding:32px 16px!important}.empty::before{display:none}
  .pagination{padding:4px 2px}
}
</style>
</head>
<body><div class="wrap">
  <div class="top"><div class="title-wrap"><div><p class="eyebrow">{{ $brand }}</p><h1>Leads</h1></div><span class="count">{{ $leads->total() }} total</span></div><a class="back" href="/">+ New lead</a></div>
  <div class="tbl"><table>
    <thead><tr><th>Time</th><th>Name</th><th>Mobile</th><th>Company</th><th>Notes</th><th>WhatsApp</th></tr></thead><tbody>
    @forelse($leads as $l)
      <tr>
        <td class="date" data-label="Time">{{ $l->created_at->format('d M, Y · h:i A') }}</td>
        <td class="name" data-label="Name">{{ $l->name }}</td>
        <td class="mobile" data-label="Mobile">+{{ $l->mobile }}</td>
        <td data-label="Company">{{ $l->company ?: '—' }}</td>
        <td class="comments" data-label="Notes">{{ $l->comments ?: '—' }}</td>
        <td data-label="WhatsApp"><span class="b {{ $l->wa_status }}">{{ $l->wa_status }}</span>@if($l->wa_status === 'accepted')<div class="m">API accepted; delivery unconfirmed.</div>@endif @if($l->wa_error)<div class="m">{{ $l->wa_error }}</div>@endif</td>
      </tr>
    @empty
      <tr><td colspan="6" class="empty">No leads have been captured yet.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  <div class="pagination">
    @if($leads->previousPageUrl())<a href="{{ $leads->previousPageUrl() }}">← Previous</a>@else<span></span>@endif
    @if($leads->nextPageUrl())<a href="{{ $leads->nextPageUrl() }}" style="float:right">Next →</a>@endif
  </div>
</div></body>
</html>
