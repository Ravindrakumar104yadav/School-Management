<x-admin::layouts>
    <x-slot:title>
        Sign in
    </x-slot:title>

    <v-login-form
        login-url="{{ route('login') }}"
        register-url="{{ route('register') }}"
        csrf-token="{{ csrf_token() }}"
        old-email="{{ old('email') }}"
        email-error="{{ $errors->first('email') }}"
    ></v-login-form>

    @pushOnce('scripts')
        <script type="text/x-template" id="v-login-form-template">
            <main class="min-h-screen bg-slate-50 px-4 py-12 sm:px-6">
                <div class="mx-auto flex min-h-[75vh] w-full max-w-md flex-col justify-center">
                    <div class="mb-8 text-center">
                        <div class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-2xl bg-emerald-900 text-xl font-bold text-white shadow-lg shadow-emerald-950/10">S</div>
                        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-emerald-800">SchoolDesk</p>
                        <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-900">Welcome back</h1>
                        <p class="mt-2 text-sm text-slate-500">Sign in to continue to your school workspace.</p>
                    </div>

                    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-8">
                        <form method="POST" :action="loginUrl" class="space-y-5">
                            <input type="hidden" name="_token" :value="csrfToken">

                            <div>
                                <label for="login-email" class="mb-2 block text-sm font-medium text-slate-700">Email address</label>
                                <input
                                    id="login-email"
                                    v-model="email"
                                    type="email"
                                    name="email"
                                    autocomplete="email"
                                    required
                                    autofocus
                                    class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10"
                                    placeholder="you@school.edu"
                                >
                                <p v-if="emailError" class="mt-2 text-sm text-rose-600" role="alert">@{{ emailError }}</p>
                            </div>

                            <div>
                                <label for="login-password" class="mb-2 block text-sm font-medium text-slate-700">Password</label>
                                <input
                                    id="login-password"
                                    v-model="password"
                                    type="password"
                                    name="password"
                                    autocomplete="current-password"
                                    required
                                    class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10"
                                    placeholder="Enter your password"
                                >
                            </div>

                            <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-emerald-900 px-4 py-3 font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-700/20">
                                Sign in
                            </button>
                        </form>

                        <p class="mt-6 text-center text-sm text-slate-500">
                            New to SchoolDesk?
                            <a :href="registerUrl" class="font-semibold text-emerald-800 hover:text-emerald-700">Create an account</a>
                        </p>
                    </section>
                </div>
            </main>
        </script>

        <script type="module">
            app.component('v-login-form', {
                template: '#v-login-form-template',

                props: {
                    loginUrl: { type: String, required: true },
                    registerUrl: { type: String, required: true },
                    csrfToken: { type: String, required: true },
                    oldEmail: { type: String, default: '' },
                    emailError: { type: String, default: '' },
                },

                data() {
                    return {
                        email: this.oldEmail,
                        password: '',
                    };
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
