<x-admin::layouts>
    <x-slot:title>
        Create account
    </x-slot:title>

    <v-register-form
        register-url="{{ route('register') }}"
        login-url="{{ route('login') }}"
        csrf-token="{{ csrf_token() }}"
        old-name="{{ old('name') }}"
        old-email="{{ old('email') }}"
        name-error="{{ $errors->first('name') }}"
        email-error="{{ $errors->first('email') }}"
        password-error="{{ $errors->first('password') }}"
    ></v-register-form>

    @pushOnce('scripts')
        <script type="text/x-template" id="v-register-form-template">
            <main class="min-h-screen bg-slate-50 px-4 py-10 sm:px-6">
                <div class="mx-auto flex min-h-[80vh] w-full max-w-lg flex-col justify-center">
                    <div class="mb-7 text-center">
                        <div class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-2xl bg-emerald-900 text-xl font-bold text-white shadow-lg shadow-emerald-950/10">S</div>
                        <p class="text-sm font-semibold uppercase tracking-[0.18em] text-emerald-800">SchoolDesk</p>
                        <h1 class="mt-3 text-3xl font-bold tracking-tight text-slate-900">Create your account</h1>
                        <p class="mt-2 text-sm text-slate-500">Set up your account to access your school workspace.</p>
                    </div>

                    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-900/5 sm:p-8">
                        <form method="POST" :action="registerUrl" class="space-y-4">
                            <input type="hidden" name="_token" :value="csrfToken">

                            <div>
                                <label for="register-name" class="mb-2 block text-sm font-medium text-slate-700">Full name</label>
                                <input
                                    id="register-name"
                                    v-model="name"
                                    type="text"
                                    name="name"
                                    autocomplete="name"
                                    required
                                    autofocus
                                    class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10"
                                    placeholder="Your name"
                                >
                                <p v-if="nameError" class="mt-2 text-sm text-rose-600" role="alert">@{{ nameError }}</p>
                            </div>

                            <div>
                                <label for="register-email" class="mb-2 block text-sm font-medium text-slate-700">Email address</label>
                                <input
                                    id="register-email"
                                    v-model="email"
                                    type="email"
                                    name="email"
                                    autocomplete="email"
                                    required
                                    class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10"
                                    placeholder="you@school.edu"
                                >
                                <p v-if="emailError" class="mt-2 text-sm text-rose-600" role="alert">@{{ emailError }}</p>
                            </div>

                            <div>
                                <label for="register-password" class="mb-2 block text-sm font-medium text-slate-700">Password</label>
                                <input
                                    id="register-password"
                                    v-model="password"
                                    type="password"
                                    name="password"
                                    autocomplete="new-password"
                                    required
                                    class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10"
                                    placeholder="At least 8 characters"
                                >
                                <p v-if="passwordError" class="mt-2 text-sm text-rose-600" role="alert">@{{ passwordError }}</p>
                            </div>

                            <div>
                                <label for="register-password-confirmation" class="mb-2 block text-sm font-medium text-slate-700">Confirm password</label>
                                <input
                                    id="register-password-confirmation"
                                    v-model="passwordConfirmation"
                                    type="password"
                                    name="password_confirmation"
                                    autocomplete="new-password"
                                    required
                                    class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-emerald-700 focus:ring-4 focus:ring-emerald-700/10"
                                    placeholder="Enter your password again"
                                >
                            </div>

                            <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-emerald-900 px-4 py-3 font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-700/20">
                                Create account
                            </button>
                        </form>

                        <p class="mt-6 text-center text-sm text-slate-500">
                            Already have an account?
                            <a :href="loginUrl" class="font-semibold text-emerald-800 hover:text-emerald-700">Sign in</a>
                        </p>
                    </section>
                </div>
            </main>
        </script>

        <script type="module">
            app.component('v-register-form', {
                template: '#v-register-form-template',

                props: {
                    registerUrl: { type: String, required: true },
                    loginUrl: { type: String, required: true },
                    csrfToken: { type: String, required: true },
                    oldName: { type: String, default: '' },
                    oldEmail: { type: String, default: '' },
                    nameError: { type: String, default: '' },
                    emailError: { type: String, default: '' },
                    passwordError: { type: String, default: '' },
                },

                data() {
                    return {
                        name: this.oldName,
                        email: this.oldEmail,
                        password: '',
                        passwordConfirmation: '',
                    };
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
