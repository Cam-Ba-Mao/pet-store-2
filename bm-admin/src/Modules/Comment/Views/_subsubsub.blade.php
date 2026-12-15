<ul class="subsubsub">
    @foreach($views as $key => $view)
        <li class="{{ $key }}">{!! $view !!}</li>
    @endforeach
</ul>