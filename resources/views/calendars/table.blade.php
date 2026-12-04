<div class="border-bottom py-3 px-3 d-sm-flex align-items-center">

    <div class="input-group w-sm-25 ms-auto py-2 py-lg-0">
        <span class="input-group-text text-body">
        <svg xmlns="http://www.w3.org/2000/svg" width="16px" height="16px" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z">
        </path>
        </svg>
        </span>
        <input type="text" id="datatable-search" class="form-control" placeholder="{{__("Search")}}">
    </div>
</div>

<div class="table-responsive">
    <table class="table text-secondary text-center" id="datatable">
        <thead class="bg-gray-100">
        <tr>
            <th>
                {{__('Name')}}
            </th>
            <th>
                {{__('Url')}}
            </th>
        </tr>
        </thead>
        <tbody>
            @foreach($calendars as $calendar)
                <tr>
                    <td>
                        <div class="d-flex">
                            <a href="@if ($calendar->user_id == Auth::user()->id) /calendars/{{$calendar->id}}/edit @else /calendars/{{$calendar->id}} @endif">
                                @if ($calendar->user_id != Auth::user()->id)
                                    <i class="pad fa fa-group"></i>
                                @else
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                @endif

                            </a>

                            <div class="my-auto">
                                <a href="@if ($calendar->user_id == Auth::user()->id) /calendars/{{$calendar->id}}/edit @else /calendars/{{$calendar->id}} @endif" class="list_calendar_item">
                                    <h6 class="mb-0 text-sm">
                                        {{$calendar->name}}
                                    </h6>
                                </a>
                            </div>
                        </div>
                    </td>
                    <td>
                        {{$calendar->url}}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
