@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <b>Quelques champs doivent être corrigés :</b>
        <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
