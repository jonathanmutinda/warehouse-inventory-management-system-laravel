
@extends('layouts.app')

@section('title', 'Audit Log Details - ' . config('app.name'))

@section('content')

@php
    $prettyJson = function ($value): ?string {
        if ($value === null || $value === []) {
            return null;
        }

        return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    };

    $oldValuesJson = $prettyJson($auditLog->old_values);
    $newValuesJson = $prettyJson($auditLog->new_values);
    $metadataJson = $prettyJson($auditLog->metadata);

    $event = strtolower((string) $auditLog->event);

    $eventClass = match ($event) {
        'created', 'received' => 'created',
        'updated' => 'updated',
        'deleted' => 'deleted',
        'approved', 'login' => 'approved',
        'logout' => 'logout',
        default => 'default',
    };
@endphp

<div class="audit-detail-page">

    {{-- Page heading --}}
    <div class="audit-detail-heading">
        <div>
            <span class="audit-eyebrow">SYSTEM MONITORING</span>
            <h1>Audit Log Details</h1>
            <p>Detailed information about this recorded system activity.</p>
        </div>

        <a href="{{ route('audit-logs.index') }}" class="audit-back-btn">
            <i class="bi bi-arrow-left"></i>
            Back to Audit Logs
        </a>
    </div>

    {{-- Activity summary banner --}}
    <div class="audit-detail-banner">
        <div class="audit-detail-banner-content">
            <span class="audit-detail-label">ACTIVITY RECORD</span>

            <h2>
                {{ ucfirst(str_replace('_', ' ', $auditLog->event)) }}
            </h2>

            <p>{{ $auditLog->description ?: 'No activity description was recorded.' }}</p>

            <div class="audit-detail-banner-meta">
                <span>
                    <i class="bi bi-grid"></i>
                    {{ ucfirst(str_replace('_', ' ', $auditLog->module)) }}
                </span>

                <span>
                    <i class="bi bi-calendar3"></i>
                    {{ $auditLog->created_at?->format('d M Y, h:i A') ?? '-' }}
                </span>
            </div>
        </div>

        <div class="audit-detail-banner-icon">
            <i class="bi bi-shield-check"></i>
        </div>
    </div>

    {{-- Activity and request information --}}
    <div class="audit-detail-grid">

        {{-- Activity --}}
        <div class="audit-detail-card">
            <div class="audit-detail-card-header">
                <span class="audit-detail-card-icon blue">
                    <i class="bi bi-activity"></i>
                </span>
                <div>
                    <h3>Activity Information</h3>
                    <p>Details of the recorded action.</p>
                </div>
            </div>

            <div class="audit-detail-card-body">

                <div class="audit-detail-row">
                    <span>Event</span>
                    <div>
                        <span class="audit-event-badge {{ $eventClass }}">
                            {{ ucfirst(str_replace('_', ' ', $auditLog->event)) }}
                        </span>
                    </div>
                </div>

                <div class="audit-detail-row">
                    <span>Module</span>
                    <strong>{{ ucfirst(str_replace('_', ' ', $auditLog->module)) }}</strong>
                </div>

                <div class="audit-detail-row">
                    <span>User</span>
                    <strong>
                        @if ($auditLog->user)
                            {{ $auditLog->user->name }}
                            <small class="audit-detail-muted">
                                {{ $auditLog->user->email }}
                            </small>
                        @else
                            System
                        @endif
                    </strong>
                </div>

                <div class="audit-detail-row">
                    <span>Auditable Type</span>
                    <strong>{{ $auditLog->auditable_type ?: '-' }}</strong>
                </div>

                <div class="audit-detail-row">
                    <span>Auditable ID</span>
                    <strong>{{ $auditLog->auditable_id ?: '-' }}</strong>
                </div>

                <div class="audit-detail-row">
                    <span>Description</span>
                    <strong>{{ $auditLog->description ?: '-' }}</strong>
                </div>

                <div class="audit-detail-row">
                    <span>Created At</span>
                    <strong>{{ $auditLog->created_at?->format('d M Y, H:i:s') ?? '-' }}</strong>
                </div>

            </div>
        </div>

        {{-- Request Context --}}
        <div class="audit-detail-card">
            <div class="audit-detail-card-header">
                <span class="audit-detail-card-icon red">
                    <i class="bi bi-pc-display"></i>
                </span>
                <div>
                    <h3>Request Context</h3>
                    <p>Technical information about the request.</p>
                </div>
            </div>

            <div class="audit-detail-card-body">

                <div class="audit-detail-row">
                    <span>IP Address</span>
                    <strong class="audit-detail-code">
                        {{ $auditLog->ip_address ?: '-' }}
                    </strong>
                </div>

                <div class="audit-detail-row">
                    <span>User Agent</span>
                    <strong class="audit-detail-break">
                        {{ $auditLog->user_agent ?: '-' }}
                    </strong>
                </div>

                <div class="audit-detail-row">
                    <span>URL</span>
                    <strong class="audit-detail-break">
                        {{ $auditLog->url ?: '-' }}
                    </strong>
                </div>

                <div class="audit-detail-row">
                    <span>HTTP Method</span>
                    <strong>
                        {{ $auditLog->method ?: '-' }}
                    </strong>
                </div>

            </div>
        </div>

    </div>

    {{-- Recorded values --}}
    <div class="audit-json-section">

        <div class="audit-json-heading">
            <div>
                <h3>Recorded Data</h3>
                <p>Review the values captured when this activity occurred.</p>
            </div>
            <span class="audit-json-label">CHANGE HISTORY</span>
        </div>

        <div class="audit-json-grid">

            {{-- Old Values --}}
            <div class="audit-json-card">
                <div class="audit-json-card-header old">
                    <div>
                        <i class="bi bi-arrow-left-circle"></i>
                        <h4>Old Values</h4>
                    </div>
                    <span>BEFORE</span>
                </div>

                <div class="audit-json-card-body">
                    @if ($oldValuesJson)
                        <pre><code>{{ $oldValuesJson }}</code></pre>
                    @else
                        <div class="audit-no-data">
                            <i class="bi bi-inbox"></i>
                            <p>No old values recorded.</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- New Values --}}
            <div class="audit-json-card">
                <div class="audit-json-card-header new">
                    <div>
                        <i class="bi bi-arrow-right-circle"></i>
                        <h4>New Values</h4>
                    </div>
                    <span>AFTER</span>
                </div>

                <div class="audit-json-card-body">
                    @if ($newValuesJson)
                        <pre><code>{{ $newValuesJson }}</code></pre>
                    @else
                        <div class="audit-no-data">
                            <i class="bi bi-inbox"></i>
                            <p>No new values recorded.</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Metadata --}}
            <div class="audit-json-card">
                <div class="audit-json-card-header metadata">
                    <div>
                        <i class="bi bi-database"></i>
                        <h4>Metadata</h4>
                    </div>
                    <span>ADDITIONAL DATA</span>
                </div>

                <div class="audit-json-card-body">
                    @if ($metadataJson)
                        <pre><code>{{ $metadataJson }}</code></pre>
                    @else
                        <div class="audit-no-data">
                            <i class="bi bi-inbox"></i>
                            <p>No metadata recorded.</p>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

    {{-- Bottom navigation --}}
    <div class="audit-detail-footer">
        <a href="{{ route('audit-logs.index') }}" class="audit-back-btn">
            <i class="bi bi-arrow-left"></i>
            Return to Audit Logs
        </a>
    </div>

</div>

@endsection
