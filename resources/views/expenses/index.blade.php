@php
    $filters = ['year' => $year, 'group' => $group, 'accounts' => $accountIds];
    $url = fn (array $params = []) => route('expenses.index', array_merge($filters, $params));
    $months = [];
    for ($m = 1; $m <= 12; $m++) {
        $months[] = ucfirst(\Carbon\Carbon::create(2000, $m, 1)->locale(app()->getLocale())->isoFormat('MMM'));
    }
    $colors = getHexaColors();
    $variation = function (?float $value) {
        if ($value === null) {
            return '<span class="text-secondary">-</span>';
        }
        // More expenses: red, less expenses: green
        $class = $value > 0 ? 'text-danger' : ($value < 0 ? 'text-success' : 'text-secondary');
        return '<span class="' . $class . '">' . ($value > 0 ? '+' : '') . number_format($value, 1, ',', ' ') . ' %</span>';
    };
    $globalVariation = $previousTotal > 0 ? round(($yearTotal - $previousTotal) * 100 / $previousTotal, 1) : null;
@endphp
<x-app-layout>
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
        <x-app.navbar />
        <div class="container-fluid py-4">
            <div class="mt-4 row">
                <div class="col-12">
                    <div class="card">
                        <div class="pb-0 card-header">
                            <div class="row">
                                <div class="col-md-6">
                                    <h5 class="">{{__('Expenses by category')}}</h5>
                                    <p class="mb-0 text-sm">
                                        <b>{{__('Expenses')}} {{ $year }}: {{ currency($yearTotal) }}</b>
                                        @if ($previousTotal > 0)
                                            <br/>
                                            {{ $year - 1 }}@if ($period) {{__('on the same period')}} ({{ formatDate($period[0]) }} - {{ formatDate($period[1]) }})@endif:
                                            {{ currency($previousTotal) }} ({!! $variation($globalVariation) !!})
                                        @endif
                                        <br/>
                                        <span class="text-xs">{{__('Transfers between your accounts are not counted.')}}</span>
                                    </p>
                                </div>
                                <div class="col-md-6 text-end">
                                    <a href="{{ route('accounts.index') }}" class="btn btn-dark btn-primary">
                                        <i class="fa fa-bank me-2"></i> {{__('Bank')}}
                                    </a>
                                </div>
                            </div>
                        </div>

                        <form method="get" action="{{ route('expenses.index') }}" class="border-bottom py-3 px-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-auto">
                                    <label class="form-label text-xs mb-0" for="year">{{__('Year')}}</label>
                                    <select class="form-select pe-5" id="year" name="year" onchange="this.form.submit()">
                                        @foreach ($years as $oneYear)
                                            <option value="{{ $oneYear }}" @selected($oneYear == $year)>{{ $oneYear }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-auto">
                                    <label class="form-label text-xs mb-0" for="group">{{__('Group by')}}</label>
                                    <select class="form-select" id="group" name="group" onchange="this.form.submit()">
                                        <option value="category" @selected($group == 'category')>{{__('Category')}}</option>
                                        <option value="parent" @selected($group == 'parent')>{{__('Parent category')}}</option>
                                    </select>
                                </div>
                                <div class="col">
                                    <span class="form-label text-xs d-block mb-1">{{__('Accounts')}}</span>
                                    @foreach ($accounts as $account)
                                        <div class="form-check form-check-inline mb-0">
                                            <input class="form-check-input" type="checkbox" name="accounts[]"
                                                   id="account-{{ $account->id }}" value="{{ $account->id }}"
                                                   @checked(in_array($account->id, $accountIds))>
                                            <label class="form-check-label text-sm" for="account-{{ $account->id }}">
                                                {{ $account->name }}
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="col-auto">
                                    @if ($category !== null)
                                        <input type="hidden" name="category" value="{{ $category }}">
                                    @endif
                                    <input type="submit" value="{{__('Filter')}}" class="btn btn-primary mb-0">
                                </div>
                            </div>
                        </form>

                        @if (session('success'))
                            <div class="alert alert-success text-white mx-3 mt-3" role="alert">{{ session('success') }}</div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger text-white mx-3 mt-3" role="alert">{{ $errors->first() }}</div>
                        @endif

                        @if (empty($rows))
                            <p class="p-4 mb-0">{{__('No expenses for these accounts.')}}</p>
                        @else
                            {{-- Distribution of the year --}}
                            <div class="row p-3">
                                <div class="col-lg-5 mb-4">
                                    <div class="card shadow-xs border h-100">
                                        <div class="card-header pb-0">
                                            <h6 class="font-weight-semibold text-lg mb-0">{{__('Distribution')}} {{ $year }}</h6>
                                        </div>
                                        <div class="card-body py-3">
                                            <div class="chart mb-2" style="height: 420px">
                                                <canvas id="chart-distribution" class="chart-canvas"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-7 mb-4">
                                    <div class="card shadow-xs border h-100">
                                        <div class="card-header pb-0">
                                            <h6 class="font-weight-semibold text-lg mb-0">{{__('Expenses')}} {{ $year }} / {{ $year - 1 }}</h6>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table text-secondary text-center" id="table-year">
                                                <thead class="bg-gray-100">
                                                <tr>
                                                    <th class="text-start">{{__('Category')}}</th>
                                                    <th>{{ $year }}</th>
                                                    <th>%</th>
                                                    <th>{{__('Per month')}}</th>
                                                    <th>{{ $year - 1 }}@if ($period)<br/><span class="text-xxs">{{__('same period')}}</span>@endif</th>
                                                    <th>{{__('Variation')}}</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @foreach ($rows as $row)
                                                    <tr @if ($row['category'] === $category) class="table-active" @endif>
                                                        <td class="text-start">
                                                            <a href="{{ $url(['category' => $row['category']]) }}#detail">{{ $row['category'] }}</a>
                                                        </td>
                                                        <td>{{ currency($row['amount']) }}</td>
                                                        <td>{{ number_format($row['share'], 1, ',', ' ') }} %</td>
                                                        <td>{{ currency($row['average']) }}</td>
                                                        <td>{{ currency($row['previous']) }}</td>
                                                        <td>{!! $variation($row['variation']) !!}</td>
                                                    </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Evolution of each category from one year to another --}}
                            <div class="px-3 pb-3">
                                <div class="card shadow-xs border">
                                    <div class="card-header pb-0">
                                        <h6 class="font-weight-semibold text-lg mb-0">{{__('Year to year evolution')}}</h6>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table text-secondary text-center" id="table-years">
                                            <thead class="bg-gray-100">
                                            <tr>
                                                <th class="text-start">{{__('Category')}}</th>
                                                @foreach ($years as $oneYear)
                                                    <th>{{ $oneYear }}</th>
                                                @endforeach
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach ($totals as $label => $categoryYears)
                                                <tr>
                                                    <td class="text-start">
                                                        <a href="{{ $url(['category' => (string) $label]) }}#detail">{{ $label }}</a>
                                                    </td>
                                                    @foreach ($years as $oneYear)
                                                        @php $amount = $categoryYears[$oneYear] ?? 0; @endphp
                                                        <td>{{ $amount != 0 ? currency($amount, 0) : '' }}</td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                            </tbody>
                                            <tfoot>
                                            <tr>
                                                <th class="text-start">{{__('Total')}}</th>
                                                @foreach ($years as $oneYear)
                                                    <th>{{ currency($yearTotals[$oneYear], 0) }}</th>
                                                @endforeach
                                            </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            {{-- Detail of a category --}}
                            @if ($category !== null)
                                <div class="px-3 pb-3" id="detail">
                                    <div class="card shadow-xs border">
                                        <div class="card-header pb-0 d-flex justify-content-between">
                                            <h6 class="font-weight-semibold text-lg mb-0">{{ $category }}</h6>
                                            <a href="{{ $url() }}" class="text-sm">{{__('Close')}}</a>
                                        </div>
                                        <div class="card-body py-3">
                                            <div class="row text-center mb-3">
                                                @foreach (array_slice(array_keys($monthly), 0, 6) as $oneYear)
                                                    <div class="col">
                                                        <span class="text-xs">{{ $oneYear }}</span><br/>
                                                        <b>{{ currency(array_sum($monthly[$oneYear])) }}</b>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <div class="chart mb-2" style="height: 320px">
                                                <canvas id="chart-category" class="chart-canvas"></canvas>
                                            </div>
                                        </div>
                                        <div class="card-header pb-0">
                                            <h6 class="font-weight-semibold mb-0">{{__('Transactions')}} {{ $year }}</h6>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table text-secondary text-center" id="table-transactions">
                                                <thead class="bg-gray-100">
                                                <tr>
                                                    <th class="text-start">{{__('Label')}}</th>
                                                    <th>{{__('Date')}}</th>
                                                    <th>{{__('Amount')}}</th>
                                                    <th>{{__('Category')}}</th>
                                                    <th>{{__('Account')}}</th>
                                                    <th></th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @foreach ($transactions as $transaction)
                                                    <tr>
                                                        <td class="text-start">{{ $transaction->name }}</td>
                                                        <td>{{ formatDate($transaction->created_at) }}</td>
                                                        <td>{{ currency(-$transaction->amount) }}</td>
                                                        <td>{{ $transaction->category }}</td>
                                                        <td>{{ $transaction->account_name }}</td>
                                                        <td>
                                                            <a href="#rules" class="text-xs" data-label="{{ $transaction->name }}"
                                                               onclick="document.getElementById('rule-pattern').value = this.dataset.label; document.getElementById('rule-category').focus();">
                                                                {{__('Change the category')}}
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endif

                        {{-- Rules: label contains => category, applied to the existing transactions and at each import --}}
                        <div class="px-3 pb-3" id="rules">
                            <div class="card shadow-xs border">
                                <div class="card-header pb-0">
                                    <h6 class="font-weight-semibold text-lg mb-0">{{__('Category rules')}}</h6>
                                    <p class="text-sm mb-0">{{__('The transactions whose label contains the text are put in the category, also at the next imports.')}}</p>
                                </div>
                                <div class="card-body py-3">
                                    <form method="post" action="{{ route('category-rules.store') }}" class="row g-2 align-items-end mb-3">
                                        @csrf
                                        <div class="col-md-5">
                                            <label class="form-label text-xs mb-0" for="rule-pattern">{{__('Label contains')}}</label>
                                            <input type="text" class="form-control" id="rule-pattern" name="pattern" required minlength="2"
                                                   maxlength="255" value="{{ old('pattern') }}" placeholder="OPTEVEN">
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label text-xs mb-0" for="rule-category">{{__('New category')}}</label>
                                            <input type="text" class="form-control" id="rule-category" name="category" required
                                                   maxlength="255" list="categories" value="{{ old('category') }}">
                                            <datalist id="categories">
                                                @foreach ($allCategories as $oneCategory)
                                                    <option value="{{ $oneCategory }}">
                                                @endforeach
                                            </datalist>
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" class="btn btn-primary mb-0 w-100">{{__('Add the rule')}}</button>
                                        </div>
                                    </form>

                                    @if ($rules->isNotEmpty())
                                        <table class="table text-secondary mb-0">
                                            <thead class="bg-gray-100">
                                            <tr>
                                                <th>{{__('Label contains')}}</th>
                                                <th>{{__('Category')}}</th>
                                                <th class="text-center">{{__('Transactions')}}</th>
                                                <th></th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach ($rules as $rule)
                                                <tr>
                                                    <td>{{ $rule->pattern }}</td>
                                                    <td>{{ $rule->category }}</td>
                                                    <td class="text-center">{{ $ruleCounts[$rule->id] ?? 0 }}</td>
                                                    <td class="text-end">
                                                        <form method="post" action="{{ route('category-rules.destroy', $rule) }}">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-link text-danger p-0 mb-0">{{__('Delete')}}</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <x-app.footer />
    </main>
</x-app-layout>

<script src="/assets/js/plugins/chartjs.min.js"></script>
<script src="/assets/js/plugins/datatables.js"></script>
<script src="/assets/js/plugins/datatables-override.js?v={{ filemtime(public_path('assets/js/plugins/datatables-override.js')) }}"></script>
<script>
    window.onload = function () {
        const colors = {!! json_encode($colors) !!};
        const euro = (value) => value.toLocaleString('fr-FR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
        // Sort on the value of "1 234,56 €", "+12,5 %", "06/03/2026" (the empty values last)
        const sortValue = (data, type) => {
            if (type !== 'sort' && type !== 'type') {
                return data;
            }
            const text = String(data).replace(/<[^>]*>/g, '').trim();
            const date = text.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
            if (date) {
                return parseInt(date[3] + date[2] + date[1]);
            }
            const value = parseFloat(text.replace(/[^0-9,\-]/g, '').replace(',', '.'));
            return isNaN(value) ? -1e12 : value;
        };
        const numberColumns = (count) => [{targets: [...Array(count).keys()].map((i) => i + 1), type: 'num', render: sortValue}];
        const tooltip = {
            backgroundColor: '#fff',
            titleColor: '#1e293b',
            bodyColor: '#1e293b',
            borderColor: '#e9ecef',
            borderWidth: 1,
            usePointStyle: true,
        };

        @if (!empty($rows))
            @php
                // The small categories are grouped, to keep the chart readable
                $chartRows = array_slice(array_filter($rows, fn ($row) => $row['amount'] > 0), 0, 12);
                $others = array_sum(array_column($rows, 'amount')) - array_sum(array_column($chartRows, 'amount'));
                $chartLabels = array_column($chartRows, 'category');
                $chartData = array_column($chartRows, 'amount');
                if ($others > 0.005) {
                    $chartLabels[] = __('Others');
                    $chartData[] = round($others, 2);
                }
            @endphp
            new Chart(document.getElementById('chart-distribution'), {
                type: 'doughnut',
                data: {
                    labels: {!! json_encode($chartLabels) !!},
                    datasets: [{data: {!! json_encode($chartData) !!}, backgroundColor: colors, hoverOffset: 4}]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {display: true, position: 'bottom'},
                        tooltip: Object.assign({}, tooltip, {
                            callbacks: {
                                label: (context) => {
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    return ' ' + euro(context.parsed) + ' (' + (context.parsed * 100 / total).toFixed(1) + ' %)';
                                }
                            }
                        })
                    }
                }
            });

            const tableOptions = {
                language: {url: '/assets/js/fr-FR.json'},
                paging: false,
                info: false,
                searching: false,
            };
            new DataTable('#table-year', Object.assign({}, tableOptions, {
                order: [[1, 'desc']], columnDefs: numberColumns(5)
            }));
            new DataTable('#table-years', Object.assign({}, tableOptions, {
                order: [[1, 'desc']], columnDefs: numberColumns({{ count($years) }})
            }));
        @endif

        @if ($category !== null)
            new Chart(document.getElementById('chart-category'), {
                type: 'bar',
                data: {
                    labels: {!! json_encode($months) !!},
                    datasets: [
                        @foreach (array_slice($monthly, 0, 4, true) as $oneYear => $amounts)
                            {
                                label: '{{ $oneYear }}',
                                data: {!! json_encode(array_values($amounts)) !!},
                                backgroundColor: colors[{{ $loop->index }}],
                                borderRadius: 4,
                            },
                        @endforeach
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {display: true, position: 'bottom'},
                        tooltip: Object.assign({}, tooltip, {
                            callbacks: {label: (context) => ' ' + context.dataset.label + ' : ' + euro(context.parsed.y)}
                        })
                    },
                    scales: {y: {beginAtZero: true}}
                }
            });

            new DataTable('#table-transactions', {
                language: {url: '/assets/js/fr-FR.json'},
                pageLength: 30,
                bLengthChange: false,
                order: [[1, 'desc']],
                columnDefs: numberColumns(2),
            });
        @endif
    };
</script>
