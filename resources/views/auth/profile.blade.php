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
                                    <h5 class="">{{__('Profile Information')}}</h5>
                                    <p class="mb-0 text-sm">

                                    </p>
                                </div>
                                <div class="col-6 text-end">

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
                                <form action="{{ route('profile.update') }}" method="post">
                                    @csrf
                                    @method('PATCH')
                                    <div class="form-group">
                                        <label for="name">{{__('Name')}}</label>
                                        <input type="text" class="form-control" id="name" name="name"
                                               value="@if (old('name') != ''){{old('name')}}@else{{Auth::user()->name}}@endif" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="email">{{__('Name')}}</label>
                                        <input type="text" class="form-control" id="email" name="email"
                                               value="@if (old('email') != ''){{old('email')}}@else{{Auth::user()->email}}@endif" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="password">{{__('Password')}}</label>
                                        <input type="password" class="form-control" id="password" name="password"
                                               value="">
                                    </div>
                                    <div class="form-group">
                                        <label for="password">{{__('Token')}} - {{config("app.url")}}/notify?email={{Auth::user()->email}}&token={{Auth::user()->token}}</label>
                                        <input type="text" class="form-control" id="token"
                                               value="{{Auth::user()->token}}">
                                    </div>
                                    <br>
                                    <button type="submit" class="btn btn-primary">{{__("Save")}}</button>
                                </form>
                            </div>
                        </div>

                        {{-- Automatic daily import of the Linxo history (php artisan linxo:import) --}}
                        <div class="row" id="linxo">
                            <div class="col-md-12 px-4 pb-4">
                                <hr>
                                <h6>{{__('Linxo automatic import')}}</h6>
                                <p class="text-sm mb-2">
                                    {{__('Every day, the history of your Linxo accounts is downloaded and imported in the Bank page.')}}
                                    @if ($user->linxo_at)
                                        <br>{{__("Last update")}}: {{ formatDate($user->linxo_at) }}
                                    @endif
                                </p>
                                @if ($user->linxo_error)
                                    <div class="alert alert-danger text-white text-sm">
                                        {{__("Last automatic import failed")}}: {{ $user->linxo_error }}
                                    </div>
                                @endif
                                <form method="post" action="{{ route('profile.setLinxo') }}">
                                    @csrf
                                    <div class="form-group">
                                        <label for="linxo_login">{{__("Linxo login")}}</label>
                                        <input type="text" class="form-control" id="linxo_login" name="linxo_login"
                                               autocomplete="off" value="{{ $user->linxo_login }}">
                                    </div>
                                    <div class="form-group">
                                        <label for="linxo_password">{{__("Linxo password")}}</label>
                                        <input type="password" class="form-control" id="linxo_password" name="linxo_password"
                                               autocomplete="new-password"
                                               placeholder="{{ $user->linxo_password ? '••••••••' : '' }}">
                                        <small class="text-xs">{{__('Leave empty to keep the saved password, remove the login to disable the import.')}}</small>
                                    </div>
                                    <button type="submit" class="btn btn-primary">{{__("Save")}}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <x-app.footer />
    </main>

</x-app-layout>
