{{-- Google for Jobs data: the same block as in the classic job page --}}
@php
$employment_type = App\Services\Jobs\GoogleJobPostingFormatter::formatJobType(optional($job->job_type)->slug ?? '');
$salary_type = App\Services\Jobs\GoogleJobPostingFormatter::formatSalaryType($job->salary_type->slug);
$currency = currentCurrencyCode();

$min_salary = $job->max_salary ? currencyConversion($job->max_salary, $currency) : 0;
$max_salary = $job->max_salary ? currencyConversion($job->max_salary, $currency) : 0;
@endphp

<script type="application/ld+json">
{
    "@context" : "https://schema.org/",
    "@type" : "JobPosting",
    "title" : "{{ $job->title }}",
    "url" : "{{ route('website.job.details', $job->slug) }}",
    "description" : {!! json_encode((string) $job->description, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) !!},
    "identifier": {
        "@type": "PropertyValue",
        "name": "{{ optional(optional($job->company)->user)->name }}",
        "value": "{{ optional(optional($job->company)->user)->id }}"
    },
    "datePosted" : "{{ \Illuminate\Support\Carbon::parse($job->created_at)->toIso8601String() }}",
    "validThrough" : "{{ !empty($job->deadline) ? \Illuminate\Support\Carbon::parse($job->deadline)->toIso8601String() : '' }}",
    
    "employmentType": "{{ $employment_type ?? 'FULL_TIME' }}",

    "applicantLocationRequirements": {
        "@type": "Country",
        "name": "{{ $job->country ?? 'United States' }}"
    },

    "jobLocationType" : "{{ $job->is_remote ? 'TELECOMMUTE' : '' }}",

    "hiringOrganization" : {
        "@type" : "Organization",
        "name" : "{{ $job->company ? $job->company->user->name : 'JobPilot' }}",
        "sameAs" : "https://www.google.com",
        "logo" : "{{ $job->company ? $job->company->logo_url : '' }}"
    },

    "jobLocation": {
        "@type": "Place",
        "address": {
            "@type": "PostalAddress",
            "addressLocality": "{{ $job->locality ?? '' }}",
            "addressRegion": "{{ $job->region ?? '' }}",
            "postalCode": "{{ $job->postcode ?? '' }}",
            "addressCountry": "{{ $job->country ?? '' }}"
        }
    },

    "baseSalary": {
        "@type": "MonetaryAmount",
        "currency": "USD",
        "value": {
          "@type": "QuantitativeValue",
          "minValue": {{ $min_salary ?? 0 }},
          "maxValue": {{ $max_salary ?? 0 }},
          "unitText": "{{ $salary_type ?? 'MONTH' }}"
        }
    }
}
</script>
