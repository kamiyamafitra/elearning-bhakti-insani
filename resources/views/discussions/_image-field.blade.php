<label class="form-label" for="image">Gambar <span class="text-muted">(opsional)</span></label>
<input type="file" id="image" name="image" class="form-control @error('image') is-invalid @enderror" accept=".png,.jpg,.jpeg,.webp" data-max-kilobytes="{{ \App\Http\Requests\StoreQuizQuestionsRequest::MAX_IMAGE_KILOBYTES }}">
@error('image')
    <div class="invalid-feedback">{{ $message }}</div>
@enderror
<div class="text-danger small mt-1 d-none" id="imageError" role="alert"></div>
<img alt="Pratinjau gambar" class="rounded bg-light mt-2 d-none" style="width: 100%; max-width: 280px; aspect-ratio: 1 / 1; object-fit: scale-down;" id="imagePreview">
<div class="form-text">PNG, JPG, atau WEBP, maksimal 2 MB. Foto yang lebih besar diperkecil otomatis.</div>

@push('scripts')
@include('teacher.quizzes._image-check')
<script>
    (function () {
        const input = document.getElementById('image');
        const errorMessage = document.getElementById('imageError');
        const submitButton = input.form.querySelector('[type="submit"]');

        input.addEventListener('change', function () {
            const file = input.files[0];
            const problem = file ? window.quizImageProblem(file) : null;

            errorMessage.textContent = problem ?? '';
            errorMessage.classList.toggle('d-none', !problem);
            window.quizShowImagePreview(document.getElementById('imagePreview'), problem ? null : file);
            input.classList.toggle('is-invalid', Boolean(problem));
            submitButton.disabled = Boolean(problem);
        });
    })();
</script>
@endpush
