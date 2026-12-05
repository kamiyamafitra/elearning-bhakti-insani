{{--
    A small card of tips that sits beside a short form on a PC (and under it on a phone).
    Put it in the right-hand column of a `form-layout` row; see resources/views/discussions/create.blade.php.
    Expects: $tips (list of plain-text sentences); optional $title (default "Tips").
--}}
<div class="card card-dashboard form-tips">
    <div class="card-body">
        <h2 class="admin-form__section-title h6 mb-3">{{ $title ?? 'Tips' }}</h2>
        <ul class="form-tips__list">
            @foreach ($tips as $tip)
                <li>
                    <i class="bi bi-lightbulb" aria-hidden="true"></i>
                    <span>{{ $tip }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</div>
