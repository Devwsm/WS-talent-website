@extends('layouts/cms')
@section('content')
    <div class="ws-login">
        <div class="ws-card">
            <div class="ws-brand">
                <a href="{{ route('home') }}" class="ws-back"><i class="bi bi-arrow-left"></i> Beranda</a>
                <div>
                    <strong>WHISNU<br>SANTIKA</strong>
                    <span>× WS Inner Circle</span>
                </div>
            </div>
            <div class="ws-body">
                <h1>Halo, tim WS</h1>
                <p>Masuk untuk urus rilisan dan komunitas.</p>
                @include('partials/flash/errors')

                <form class="ws-form" action="{{ route('login.proses') }}" method="POST">
                    @csrf

                    <div>
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" placeholder="Masukkan username"
                            autocomplete="username" required value="{{ old('username') }}">
                    </div>

                    <div>
                        <label for="password">Password</label>
                        <div class="ws-pw">
                            <input type="password" id="password" name="password" placeholder="Masukkan password"
                                autocomplete="current-password" required>
                            <button type="button" id="togglePassword" aria-label="Tampilkan password" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit">
                        Masuk ke studio →
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        const pwInput = document.getElementById("password");
        const toggleBtn = document.getElementById("togglePassword");

        toggleBtn?.addEventListener("click", () => {
            const isHidden = pwInput.type === "password";
            pwInput.type = isHidden ? "text" : "password";
            toggleBtn.querySelector("i").className = isHidden ? "bi bi-eye-slash" : "bi bi-eye";
            toggleBtn.setAttribute("aria-label", isHidden ? "Sembunyikan password" : "Tampilkan password");
            toggleBtn.setAttribute("aria-pressed", isHidden ? "true" : "false");
        });
    </script>
@endsection
