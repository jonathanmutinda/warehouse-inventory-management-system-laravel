
@extends('layouts.app')

@section('title', 'Audit Logs - ' . config('app.name'))

@section('content')

@php
    $auditLogs = $auditLogs ?? collect();
    $users = $users ?? collect();
    $modules = $modules ?? collect();
    $events = $events ?? collect();
    $filters = $filters ?? [];

    $eventColors = [
        'created' => 'created',
        'updated' => 'updated',
        'deleted' => 'deleted',
        'login' => 'login',
        'logout' => 'logout',
        'approved' => 'approved',
        'received' => 'received',
    ];
@endphp

<div class="audit-page">

    {{-- Page heading --}}
    <div class="audit-page-heading">
        <div>
            <span class="audit-eyebrow">SYSTEM MONITORING</span>
            <h1>Audit Logs</h1>
            <p>Monitor user activities and review changes made across the system.</p>
        </div>

        <div class="audit-heading-icon">AL</div>
    </div>

    {{-- Information banner --}}
    <div class="audit-welcome">
        <div>
            <span class="audit-welcome-label">ACTIVITY & SECURITY</span>
            <h2>Keep Track of Every Important Action</h2>
            <p>
                Review system activity, identify who performed an action,
                and trace changes across your inventory operations.
            </p>
        </div>

        <div class="audit-welcome-symbol">✓</div>
    </div>

    {{-- Filters --}}
    <div class="audit-filter-card">
        <div class="audit-filter-heading">
            <div>
                <h3>Filter Activity</h3>
                <p>Find audit records using the available filters.</p>
            </div>
            <span class="audit-filter-label">SEARCH FILTERS</span>
        </div>

        <form method="GET" action="{{ route('audit-logs.index') }}">
            <div class="audit-filter-grid">

                <div class="audit-field">
                    <label for="user_id">User</label>
                    <select name="user_id" id="user_id"
                        class="@error('user_id') is-invalid @enderror">
                        <option value="">All Users</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}"
                                @selected((string) data_get($filters, 'user_id', '') === (string) $user->id)>
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="audit-field">
                    <label for="module">Module</label>
                    <select name="module" id="module"
                        class="@error('module') is-invalid @enderror">
                        <option value="">All Modules</option>
                        @foreach ($modules as $module)
                            <option value="{{ $module }}"
                                @selected(data_get($filters, 'module') === $module)>
                                {{ ucfirst(str_replace('_', ' ', $module)) }}
                            </option>
                        @endforeach
                    </select>
                    @error('module')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="audit-field">
                    <label for="event">Event</label>
                    <select name="event" id="event"
                        class="@error('event') is-invalid @enderror">
                        <option value="">All Events</option>
                        @foreach ($events as $event)
                            <option value="{{ $event }}"
                                @selected(data_get($filters, 'event') === $event)>
                                {{ ucfirst(str_replace('_', ' ', $event)) }}
                            </option>
                        @endforeach
                    </select>
                    @error('event')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="audit-field">
                    <label for="date_from">Date From</label>
                    <input type="date" name="date_from" id="date_from"
                        value="{{ data_get($filters, 'date_from') }}"
                        class="@error('date_from') is-invalid @enderror">
                    @error('date_from')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

                <div class="audit-field">
                    <label for="date_to">Date To</label>
                    <input type="date" name="date_to" id="date_to"
                        value="{{ data_get($filters, 'date_to') }}"
                        class="@error('date_to') is-invalid @enderror">
                    @error('date_to')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            <div class="audit-filter-actions">
                <a href="{{ route('audit-logs.index') }}" class="audit-reset-btn">
                    Reset Filters
                </a>

                <button type="submit" class="audit-filter-btn">
                    Apply Filters
                </button>
            </div>
        </form>
    </div>

    {{-- Audit records --}}
    <div class="audit-table-card">

        <div class="audit-table-heading">
            <div>
                <h3>Activity History</h3>
                <p>Recorded actions and system changes.</p>
            </div>

            <span class="audit-record-label">AUDIT RECORDS</span>
        </div>

        <div class="table-responsive">
            <table class="audit-modern-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>User</th>
                        <th>Event</th>
                        <th>Module</th>
                        <th>Description</th>
                        <th>IP Address</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($auditLogs as $auditLog)
                        @php
                            $event = strtolower((string) $auditLog->event);
                            $eventClass = $eventColors[$event] ?? 'default';
                        @endphp

                        <tr>
                            <td>
                                <div class="audit-date">
                                    {{ $auditLog->created_at?->format('d M Y') ?? '-' }}
                                </div>
                                <small class="audit-time">
                                    {{ $auditLog->created_at?->format('h:i A') ?? '-' }}
                                </small>
                            </td>

                            <td>
                                @if ($auditLog->user)
                                    <div class="audit-user">
                                        <span class="audit-user-avatar">
                                            {{ strtoupper(substr($auditLog->user->name, 0, 1)) }}
                                        </span>
                                        <div>
                                            <strong>{{ $auditLog->user->name }}</strong>
                                            <small>{{ $auditLog->user->email }}</small>
                                        </div>
                                    </div>
                                @else
                                    <span class="audit-system-user">System</span>
                                @endif
                            </td>

                            <td>
                                <span class="audit-event-badge {{ $eventClass }}">
                                    {{ ucfirst(str_replace('_', ' ', $auditLog->event)) }}
                                </span>
                            </td>

                            <td>
                                <span class="audit-module-badge">
                                    {{ ucfirst(str_replace('_', ' ', $auditLog->module)) }}
                                </span>
                            </td>

                            <td class="audit-description">
                                {{ $auditLog->description ?: '-' }}
                            </td>

                            <td>
                                <span class="audit-ip">
                                    {{ $auditLog->ip_address ?: '-' }}
                                </span>
                            </td>

                            <td class="text-end">
                                <a href="{{ route('audit-logs.show', $auditLog) }}"
                                   class="audit-view-btn">
                                    View Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="audit-empty-state">
                                    <div class="audit-empty-icon">AL</div>
                                    <h4>No Audit Records Found</h4>
                                    <p>There are no records matching your selected filters.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($auditLogs, 'hasPages') && $auditLogs->hasPages())
            <div class="audit-pagination">
                {{ $auditLogs->links() }}
            </div>
        @endif

    </div>

</div>

@endsection
