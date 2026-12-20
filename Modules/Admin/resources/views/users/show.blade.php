@extends('admin::layouts.app')

@section('title', 'User: '.$user->name)

@section('content')
    @include('admin::components.page-header', ['title' => $user->name, 'subtitle' => $user->email])

    <div class="row g-3 mb-3">
        <div class="col-md-6">@include('admin::components.stat-card', ['label' => 'Profile completion', 'value' => $overview['completion_percent'].'%', 'icon' => 'bi-clipboard-check'])</div>
        <div class="col-md-6">@include('admin::components.stat-card', ['label' => 'Account status', 'value' => ucfirst($user->status), 'icon' => 'bi-shield-check'])</div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card p-3 mb-3">
                <h6 class="mb-3">Profile</h6>
                <dl class="row mb-0">
                    <dt class="col-4">Name</dt><dd class="col-8">{{ $user->name }}</dd>
                    <dt class="col-4">Email</dt><dd class="col-8">{{ $user->email }}</dd>
                    <dt class="col-4">Phone</dt><dd class="col-8">{{ $user->phone_code }} {{ $user->phone_number }}</dd>
                    <dt class="col-4">Kennitala</dt><dd class="col-8">{{ \Modules\Core\Support\Kennitala::mask($user->kennitala) ?? '—' }}</dd>
                    <dt class="col-4">Registered</dt><dd class="col-8">{{ $user->created_at }}</dd>
                </dl>
            </div>

            <div class="card p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">Profile completion</h6>
                    <span class="small text-muted">{{ $overview['completed_count'] }} / {{ $overview['total_count'] }} sections</span>
                </div>
                <div class="progress mb-3" style="height: 8px;">
                    <div class="progress-bar" style="width: {{ $overview['completion_percent'] }}%"></div>
                </div>
                @foreach ($overview['groups'] as $group)
                    <div class="{{ $loop->last ? '' : 'mb-3 pb-3 border-bottom' }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold"><i class="bi {{ $group['icon'] }} me-2"></i>{{ $group['label'] }}</span>
                            <span class="badge {{ $group['completed'] === $group['total'] ? 'bg-success' : 'bg-light text-muted border' }}">
                                {{ $group['completed'] }}/{{ $group['total'] }}
                            </span>
                        </div>
                        <div class="row row-cols-2 g-2 small ps-4">
                            @foreach ($group['sections'] as $section => $done)
                                <div class="col d-flex align-items-center gap-2">
                                    <i class="bi {{ $done ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }}"></i>
                                    {{ $section }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="col-md-6">
            <div class="card p-3 mb-3">
                <h6 class="mb-3">Status</h6>
                <form method="POST" action="{{ route('admin.users.update-status', $user) }}" id="statusForm">
                    @csrf @method('PUT')
                    <div class="d-flex gap-2 mb-2">
                        <select name="status" class="form-select" id="statusSelect">
                            @foreach (['active', 'suspended', 'deceased'] as $status)
                                <option value="{{ $status }}" @selected($user->status === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-primary text-nowrap">Update</button>
                    </div>
                    <div id="deceasedReasonField" class="d-none">
                        <label class="form-label small text-muted">Reason (required to mark as deceased)</label>
                        <textarea name="reason" class="form-control form-control-sm" rows="2">{{ old('reason') }}</textarea>
                    </div>
                    @if ($user->status === 'deceased')
                        <p class="text-muted small mt-2 mb-0">
                            Marked deceased {{ $user->deceased_at?->format('Y-m-d H:i') }}
                            @if ($user->deceased_confirmed_by) by admin #{{ $user->deceased_confirmed_by }} @endif
                            ({{ $user->deceased_source }}).
                        </p>
                    @endif
                </form>
            </div>

            @if ($user->status === 'deceased' && \Illuminate\Support\Facades\Route::has('admin.emergency-access.index'))
                <div class="card p-3 mb-3 border-warning">
                    <h6 class="mb-2"><i class="bi bi-shield-lock-fill me-1"></i>Emergency Access</h6>
                    <p class="text-muted small mb-2">This customer is marked deceased. Request access to their full vault (a different admin must approve before it unlocks).</p>
                    <a href="{{ route('admin.emergency-access.index') }}?user={{ $user->id }}" class="btn btn-sm btn-outline-warning">Request Emergency Access</a>
                </div>
            @endif

            <div class="card p-3 mb-3">
                <h6 class="mb-3">Subscription &amp; billing</h6>
                @if ($user->subscription)
                    <dl class="row mb-0">
                        <dt class="col-5">Plan</dt><dd class="col-7">{{ $user->subscription->plan?->name ?? '—' }}</dd>
                        <dt class="col-5">Status</dt><dd class="col-7">{{ ucfirst($user->subscription->status) }}</dd>
                    </dl>
                @else
                    <p class="text-muted mb-0 small">No subscription plan selected.</p>
                @endif

                @if ($user->userSubscriptions->isNotEmpty())
                    <hr>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Type</th><th>Amount</th><th>Cycle</th></tr></thead>
                        <tbody>
                            @foreach ($user->userSubscriptions as $sub)
                                <tr>
                                    <td>{{ $sub->subscriptionType?->name ?? $sub->name }}</td>
                                    <td>{{ $sub->amount }}</td>
                                    <td>{{ $sub->billing_cycle ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="mt-3" onsubmit="return confirm('Delete this user?');">
        @csrf @method('DELETE')
        <button class="btn btn-outline-danger btn-sm">Delete User</button>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const select = document.getElementById('statusSelect');
    const field = document.getElementById('deceasedReasonField');
    if (!select || !field) return;
    function sync() { field.classList.toggle('d-none', select.value !== 'deceased'); }
    select.addEventListener('change', sync);
    sync();
})();
</script>
@endpush
