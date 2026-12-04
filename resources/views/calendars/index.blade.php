<x-app-layout>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
        <x-app.navbar />
        <div class="py-4 container-fluid">
            <div class="mt-4 row">
                <div class="col-12">
                    <div class="card">
                        <div class="pb-0 card-header">
                            <div class="row">
                                <div class="col-6">
                                    <h5 class="">{{__('Calendar Management')}}</h5>
                                    <p class="mb-0 text-sm">
                                        <a href="/calendar/{{Auth::user()->id}}?token={{Auth::user()->token}}">{{__("Calendar")}}</a>
                                    </p>
                                </div>
                                <div class="col-6 text-end">
                                    <a href="{{ route('calendars.create') }}" class="btn btn-dark btn-primary d-none d-lg-inline-block">
                                        <i class="fas fa-plus me-2"></i> {{__("Add calendar")}}
                                    </a>
                                    <a href="{{ route('calendars.create') }}" class="btn btn-dark btn-primary d-inline-block d-lg-none">
                                        <i class="fas fa-plus me-2"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="row justify-content-center">
                            <div class="col-md-12 px-4">
                                @if (session('success'))
                                    <div class="alert alert-success" role="alert" id="alert">
                                        {{ session('success') }}
                                    </div>
                                @endif
                                @if (session('error'))
                                    <div class="alert alert-danger" role="alert" id="alert">
                                        {{ session('error') }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        @include("/calendars/table", compact('calendars'))
                    </div>
                </div>
            </div>
        </div>
        <x-app.footer />
    </main>

</x-app-layout>
