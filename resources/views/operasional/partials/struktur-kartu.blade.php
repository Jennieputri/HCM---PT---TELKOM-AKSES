<div
	class="kartu-karyawan"
	data-nama="{{ $member->nama }}"
	data-jabatan="{{ $member->nama_jabatan }}"
	data-sub-unit="{{ $member->sub_unit }}"
>
	<label class="foto-upload" title="Coba foto (tidak disimpan)">
		<img src="{{ asset("assets/images/defaultprofile.png") }}" alt="" width="44" height="44" class="foto-preview" />
		<i class="bi bi-camera foto-ikon" aria-hidden="true"></i>
		<input
			type="file"
			class="foto-input visually-hidden"
			accept="image/*"
			aria-label="Coba foto {{ $member->nama }} (tidak disimpan)"
		/>
	</label>

	<div class="kartu-isi">
		<button type="button" class="karyawan-nama">{{ $member->nama }}</button>
		<span class="karyawan-jabatan">{{ Str::chopEnd($member->nama_jabatan, " Palangkaraya") }}</span>
	</div>
</div>
