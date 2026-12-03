{{-- Questions and answers: works without JavaScript (details/summary), with FAQPage JSON-LD. --}}
<section class="wb-block wb-faq">
    @foreach ($items as $item)
    <details class="wb-faq-item">
        <summary>{{ $item['question'] }}</summary>
        <div class="wb-faq-answer">{{ $item['answer'] }}</div>
    </details>
    @endforeach
    {{ $jsonLd }}
</section>
