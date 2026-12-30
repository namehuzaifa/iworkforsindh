@props(['job'])
@if ($job->salary_mode == 'range'){{ currencyAmountShort($job->min_salary) }} – {{ currencyAmountShort($job->max_salary) }} {{ currentCurrencyCode() }}@else{{ $job->custom_salary ?: __('negotiable') }}@endif
