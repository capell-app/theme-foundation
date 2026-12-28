<div class="faulty-block-outer">
    @push('faulty-block-stack')
        <script>
            window.halfDrawn = true;
        </script>
    @endpush

    @section('faulty-block-section')
        <x-faulty-block::frame>
            Half drawn words
            @php
                throw_if(config('testing.faulty_block_works') !== true, RuntimeException::class, 'private-fault-reason');
            @endphp

            Block that works again
        </x-faulty-block::frame>
    @endsection

    @yield('faulty-block-section')
</div>
