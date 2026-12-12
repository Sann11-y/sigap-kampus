@if (session('status'))
    <div role="status" class="mb-6 flex items-start justify-between gap-3 rounded-xl border border-sigap-secondary/20 bg-sigap-success-soft px-4 py-3 text-sm text-sigap-on-success-soft">
        <div class="flex items-start gap-2.5 min-w-0">
            <svg class="mt-0.5 size-4 shrink-0 text-sigap-secondary" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
            </svg>
            <p class="font-medium break-words">{{ session('status') }}</p>
        </div>
    </div>
@endif

@if (session('error'))
    <div role="alert" class="mb-6 flex items-start gap-2.5 rounded-xl border border-sigap-error/20 bg-sigap-error-soft px-4 py-3 text-sm text-sigap-on-error-soft">
        <svg class="mt-0.5 size-4 shrink-0 text-sigap-error" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
        </svg>
        <p class="font-medium break-words">{{ session('error') }}</p>
    </div>
@endif
