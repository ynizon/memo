<x-app-layout>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
        <x-app.navbar />
        <div class="container-fluid py-4">
            <div class="mt-4 row">
                <div class="col-12">
                    <div class="card">
                        <div class="pb-0 card-header">
                            <div class="row">
                                <div class="col-6">
                                    <h5 class="">{{__('Calendar Management')}}</h5>
                                    <p class="mb-0 text-sm">

                                    </p>
                                </div>
                                <div class="col-6 text-end">
                                    <a href="{{ route('calendars.create') }}" class="btn btn-dark btn-primary">
                                        <i class="fas fa-plus me-2"></i> {{__("Add calendar")}}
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

                                @if ($errors->any())
                                    <div class="alert alert-danger">
                                        <ul>
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12 px-4">
                                <form action="@if ($calendar->id > 0) {{ route('calendars.update', $calendar->id) }} @else {{ route('calendars.store') }} @endif"
                                method="post" enctype="multipart/form-data">
                                    @if ($calendar->id > 0)
                                        @method('PUT')
                                    @endif
                                    @csrf

                                    <div class="form-group">
                                        <label for="name">{{__('Name')}}</label>
                                        <input type="text" class="form-control" id="name" name="name"
                                               value="@if (old('name') != ''){{old('name')}}@else{{$calendar->name}}@endif" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="url">{{__('Url')}}</label>
                                        <input type="text" class="form-control" id="url" name="url"
                                               value="@if (old('url') != ''){{old('url')}}@else{{$calendar->url}}@endif" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="color">{{__('Color code')}}</label>
                                        <input type="text" class="colorpicker form-control" id="color" name="color"
                                               value="@if (old('color') != ''){{old('color')}}@else{{$calendar->color}}@endif" required>
                                    </div>
                                    <br>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="pad fas fa-save" aria-hidden="true"></i>{{__("Save")}}
                                        </button>
                                </form>
                                @if ($calendar->id > 0)
                                    <form action="{{ route('calendars.destroy', $calendar->id) }}" method="post">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger float-end"><i class="pad fas fa-trash" aria-hidden="true"></i>
                                            {{__("Delete")}}</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <x-app.footer />
    </main>

    <script>
        window.onload = function(e){
            $('.colorpicker').colorpicker();
        };
    </script>
</x-app-layout>
