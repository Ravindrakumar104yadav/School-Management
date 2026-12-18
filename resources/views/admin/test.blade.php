
<x-admin::layouts>

    <x-slot:title>
        Test Page
    </x-slot>

    <div class="p-6">

        <v-test></v-test>

    </div>

    @pushOnce('scripts')

        <script type="text/x-template" id="v-test-template">
            <div class="mt-6">

                <h2 class="text-xl font-bold">
                    Timer
                </h2>

                <div class="mt-4 text-4xl font-mono font-bold">
                    @{{ formattedTime }}
                </div>

                <div class="mt-4 flex gap-2">

                    <button
                        type="button"
                        @click="start"
                        class="px-4 py-2 bg-green-600 text-white rounded"
                    >
                        Start
                    </button>

                    <button
                        type="button"
                        @click="stop"
                        class="px-4 py-2 bg-yellow-600 text-white rounded"
                    >
                        Stop
                    </button>

                    <button
                        type="button"
                        @click="clear"
                        class="px-4 py-2 bg-red-600 text-white rounded"
                    >
                        Clear
                    </button>

                </div>

            </div>
        </script>

        <script type="module">

            app.component('v-test', {

                template: '#v-test-template',

                data() {
                    return {
                        elapsed: 0,
                        timer: null,
                        startTime: null
                    };
                },

                computed: {

                    formattedTime() {

                        const minutes = Math.floor(
                            this.elapsed / 60000
                        );

                        const seconds = Math.floor(
                            (this.elapsed % 60000) / 1000
                        );

                        const milliseconds = this.elapsed % 1000;

                        return (
                            String(minutes).padStart(2, '0') +
                            ':' +
                            String(seconds).padStart(2, '0') +
                            ':' +
                            String(milliseconds).padStart(3, '0')
                        );
                    }

                },

                methods: {

                    start() {

                        if (this.timer !== null) {
                            return;
                        }

                        this.startTime = Date.now() - this.elapsed;

                        this.timer = setInterval(() => {

                            this.elapsed =
                                Date.now() - this.startTime;

                        }, 10);

                    },

                    stop() {

                        clearInterval(this.timer);

                        this.timer = null;

                    },

                    clear() {

                        this.stop();

                        this.elapsed = 0;
                        this.startTime = null;

                    }

                },

                beforeUnmount() {

                    this.stop();

                }

            });
        console.log('v-test script loaded');
        </script>

    @endPushOnce

</x-admin::layouts>