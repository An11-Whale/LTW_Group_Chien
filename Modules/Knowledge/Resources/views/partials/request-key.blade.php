@php($previousKey = old('idempotency_key'))
<input type="hidden" name="idempotency_key" value="{{ !$errors->has('idempotency_key') && is_string($previousKey) ? $previousKey : $newKey }}">
@error('idempotency_key') <div class="error" role="alert">{{ $message }}</div> @enderror
@error('form') <div class="error" role="alert">{{ $message }}</div> @enderror
