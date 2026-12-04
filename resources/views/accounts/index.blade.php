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
                                    <h5 class="">{{__('Account Management')}}</h5>
                                    <p class="mb-0 text-sm">
                                        <b>{{__("Total available")}}: {{currency($total)}}</b>
                                        <br/>
                                        {{__("Last update")}}: {{formatDate(Auth::user()->linxo_at)}}
                                        <br/>
                                        @if ($totalPaid != 0 && $totalToPaid != 0)
                                            <br/>
                                            <b>{{__("Loan Management")}}</b>
                                            <br/>
                                            {{__("Already paid")}}: {{currency($totalPaid)}} / {{currency($totalToPaid)}}
                                        @endif
                                    </p>
                                </div>
                                <div class="col-6 text-end">
                                    <form method="post" action="/accounts/add_csv" enctype="multipart/form-data">
                                        {{ csrf_field() }}
                                        <label for="linxo" class="btn btn-dark btn-primary" >
                                            <input id="linxo" type="file" name="linxo_csv" class="d-none"
                                                   onchange="this.form.submit();">
                                            <span >
                                                <i class="fas fa-plus me-2"></i> {{__("Send Linxo history csv file")}}
                                            </span>
                                        </label>
                                    </form>

                                    <form method="post" action="/users/linxo" class="d-flex justify-content-end gap-2 mb-2">
                                        {{ csrf_field() }}
                                        <input type="text" name="linxo_login" class="form-control form-control-sm w-auto"
                                               placeholder="{{__("Linxo login")}}" autocomplete="off"
                                               value="{{ Auth::user()->linxo_login }}">
                                        <input type="password" name="linxo_password" class="form-control form-control-sm w-auto"
                                               autocomplete="new-password"
                                               placeholder="{{ Auth::user()->linxo_password ? '••••••••' : __("Linxo password") }}">
                                        <button type="submit" class="btn btn-sm btn-dark mb-0">{{__("Save")}}</button>
                                    </form>
                                    @if (Auth::user()->linxo_error)
                                        <p class="text-danger text-xs">{{__("Last automatic import failed")}}: {{ Auth::user()->linxo_error }}</p>
                                    @endif

                                    <label class="btn btn-dark btn-primary" >
                                            <span >
                                                <a style="color:#fff" href="/loans">{{__("Loan Management")}}</a>
                                            </span>
                                    </label>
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
                                        <th class="align-middle">
                                            {{__("Name")}}
                                        </th>
                                        <th>
                                            {{__("Amount")}}
                                        </th>
                                        <th>
                                            {{__("Status")}}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($accounts as $account)
                                        <tr data-active="{{$account->active ? 1 : 0}}">
                                            <td class="align-middle bg-transparent border-bottom">
                                                <div class="d-flex">
                                                    <a href="/accounts/{{$account->id}}/edit">
                                                        <i class="fa {{$account->icon}}"></i>
                                                        &nbsp;&nbsp;{{__($account->name)}}
                                                    </a>
                                                </div>
                                            </td>
                                            <td class="align-middle bg-transparent border-bottom">
                                                @if ($account->lastAmount()->amount != null)
                                                    {{$account->lastAmount()->amount}}
                                                @else
                                                    0
                                                @endif
                                            </td>
                                            <td class="align-middle bg-transparent border-bottom">
                                                <span class="badge badge-sm border @if (!$account->active)
                                                    border-secondary text-secondary bg-secondary @else border-success text-success bg-success @endif">
                                                    <a href="/accounts/{{$account->id}}/edit">
                                                        @if ($account->active) ON @else OFF @endif
                                                    </a>
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>{{__("Total ON")}}
                                            <br/>{{__("Total full")}}
                                        </th>
                                        <th></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <br/>

                        <div class="row">
                            <div class="col-lg-6 col-md-6 mb-md-0 mb-4">
                                <div class="card shadow-xs border h-100">
                                    <div class="card-header pb-0">
                                        <h6 class="font-weight-semibold text-lg mb-0">{{__('Monthly Budget')}}</h6>
                                    </div>
                                    <div class="card-body py-3">
                                        <div class="chart mb-2">
                                            <canvas id="chart-monthly" class="chart-canvas"
                                                    height="240" style="display: block; box-sizing: border-box;
                                            height: 240px; width: 474px;" width="474">
                                            </canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6 col-md-6 mb-md-0 mb-4">
                                <div class="card shadow-xs border h-100">
                                    <div class="card-header pb-0">
                                        <h6 class="font-weight-semibold text-lg mb-0">{{__('Yearly Budget')}}</h6>
                                    </div>
                                    <div class="card-body py-3">
                                        <div class="chart mb-2">
                                            <canvas id="chart-yearly" class="chart-canvas"
                                                    height="240" style="display: block; box-sizing: border-box;
                                            height: 240px; width: 474px;" width="474">
                                            </canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <script src="/assets/js/plugins/chartjs.min.js"></script>
                            <script>
                                function generateRandomColors(numColors) {
                                    return [
                                        'rgb(255, 99, 132)',
                                        'rgb(54, 162, 235)',
                                        'rgb(255, 205, 86)',
                                        'rgb(143, 85, 219)',
                                        'rgb(219, 112, 147)',
                                        'rgb(255, 127, 80)',
                                        'rgb(0, 191, 255)',
                                        'rgb(127, 255, 0)',
                                        'rgb(255, 215, 0)',
                                        'rgb(25, 25, 112)',
                                        'rgb(220, 20, 60)',
                                        'rgb(154, 205, 50)',
                                        'rgb(70, 130, 180)',
                                        'rgb(240, 230, 140)',
                                        'rgb(139, 0, 139)',
                                        'rgb(255, 140, 0)',
                                        'rgb(32, 178, 170)',
                                        'rgb(255, 182, 193)'
                                    ];
                                }

                                let ctx = document.getElementById("chart-monthly").getContext("2d");
                                const dynamicColors = generateRandomColors(20);
                                let chart = new Chart(ctx, {
                                    type: "doughnut",
                                    data: {
                                        labels: {!! json_encode($charts['monthly']['labels'], JSON_PRETTY_PRINT)!!},
                                        datasets: [{
                                            data: {!! json_encode($charts['monthly']['datasets'], JSON_PRETTY_PRINT)!!},
                                            backgroundColor: dynamicColors,
                                            hoverOffset: 4
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                display: true,
                                                position: 'bottom',
                                            },
                                            tooltip: {
                                                backgroundColor: '#fff',
                                                titleColor: '#1e293b',
                                                bodyColor: '#1e293b',
                                                borderColor: '#e9ecef',
                                                borderWidth: 1,
                                                usePointStyle: true
                                            }
                                        },
                                    }
                                });

                                ctx = document.getElementById("chart-yearly").getContext("2d");

                                chart = new Chart(ctx, {
                                    type: "doughnut",
                                    data: {
                                        labels: {!! json_encode($charts['yearly']['labels'], JSON_PRETTY_PRINT)!!},
                                        datasets: [{
                                            data: {!! json_encode($charts['yearly']['datasets'], JSON_PRETTY_PRINT)!!},
                                            backgroundColor: dynamicColors,
                                            hoverOffset: 4
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                display: true,
                                                position: 'bottom',
                                            },
                                            tooltip: {
                                                backgroundColor: '#fff',
                                                titleColor: '#1e293b',
                                                bodyColor: '#1e293b',
                                                borderColor: '#e9ecef',
                                                borderWidth: 1,
                                                usePointStyle: true
                                            }
                                        },
                                    }
                                });
                            </script>
                        </div>

                        <div class="row mt-4">
                            <div class="col-lg-12 col-md-12 mb-md-0 mb-4">
                                <div class="card shadow-xs border h-100">
                                    <div class="card-header pb-0">
                                        <h6 class="font-weight-semibold text-lg mb-0">{{__("Evolution")}}</h6>
                                    </div>
                                    <div class="ms-auto d-flex">
                                        <input type="date" value="{{Auth::user()->bank_start_at}}"
                                               onchange="updateBankDate(this, 'start')"
                                               class="btn btn-sm btn-white mb-0 me-2"/>
                                        <input type="date" value="{{Auth::user()->bank_end_at}}"
                                               onchange="updateBankDate(this, 'end')"
                                               class="btn btn-sm btn-white mb-0 me-2"/>
                                    </div>
                                    <div class="card-body py-3">
                                        <div class="chart mb-2">
                                            <canvas id="chart" class="chart-canvas"
                                                    style="display: block; box-sizing: border-box;
                                            height: 440px; width: 474px;">
                                            </canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <script>
                                function updateBankDate(field, name)
                                {
                                    const url = `/users/bank/${name}`;
                                    const data = {
                                        value: field.value
                                    };

                                    fetch(url, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                        },
                                        body: JSON.stringify(data)
                                    })
                                    .then(response => {
                                        if (!response.ok) {
                                            throw new Error('Erreur réseau lors de la mise à jour');
                                        }
                                        window.location.reload();
                                    })
                                    .catch(error => {
                                        console.error('Erreur :', error);
                                    });
                                }

                                ctx = document.getElementById("chart").getContext("2d");
                                chart = new Chart(ctx, {
                                    type: "line",
                                    data: {
                                        labels: {!! json_encode($charts['all']['labels'], JSON_PRETTY_PRINT)!!},
                                        datasets: [
                                            @foreach ($charts['all']['accounts'] as $accountId => $datas)
                                                {
                                                    hidden: {{$datas['hidden']}},
                                                    label: "{{$datas['label']}}",
                                                    data: {!! json_encode($datas['data'], JSON_PRETTY_PRINT)!!},
                                                    hoverOffset: 4,
                                                    backgroundColor: '{{$datas['color']}}',
                                                    borderColor: '{{$datas['color']}}',
                                                    pointStyle: 'circle',
                                                    pointRadius: 5,
                                                    pointHoverRadius: 8
                                                },
                                            @endforeach
                                        ]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                display: true,
                                                position: 'bottom',
                                            },
                                            tooltip: {
                                                backgroundColor: '#fff',
                                                titleColor: '#1e293b',
                                                bodyColor: '#1e293b',
                                                borderColor: '#e9ecef',
                                                borderWidth: 1,
                                                usePointStyle: true
                                            }
                                        },
                                        scales: {
                                            x: {
                                                title: {
                                                    display: true,
                                                    text: "{{__("Date")}}"
                                                },
                                                ticks: {
                                                    autoSkip: true,
                                                    maxTicksLimit: 12
                                                }
                                            },
                                            y: {
                                                title: {
                                                    display: true,
                                                    text: "{{__("Amount")}}"
                                                },
                                            }
                                        },
                                    }
                                });
                            </script>
                        </div>

                        <div class="row mt-4">
                            <div class="col-lg-12 col-md-12 mb-md-0 mb-4">
                                <div class="card shadow-xs border h-100">
                                    <div class="card-header pb-0">
                                        <h6 class="font-weight-semibold text-lg mb-0">{{__("Loan Evolution")}}</h6>
                                    </div>
                                    <div class="card-body py-3">
                                        <div class="chart mb-2">
                                            <canvas id="chart-loan" class="chart-canvas"
                                                    style="display: block; box-sizing: border-box;
                                            height: 440px; width: 474px;">
                                            </canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <script>
                                ctx = document.getElementById("chart-loan").getContext("2d");
                                chart = new Chart(ctx, {
                                    type: "line",
                                    data: {
                                        labels: {!! json_encode($loanCharts['all']['labels'], JSON_PRETTY_PRINT)!!},
                                        datasets: [
                                                @foreach ($loanCharts['all']['loans'] as $loanId => $datas)
                                            {
                                                hidden: {{$datas['hidden']}},
                                                label: "{{$datas['label']}}",
                                                data: {!! json_encode($datas['data'], JSON_PRETTY_PRINT)!!},
                                                hoverOffset: 4,
                                                backgroundColor: '{{$datas['color']}}',
                                                borderColor: '{{$datas['color']}}',
                                                pointStyle: 'circle',
                                                pointRadius: 5,
                                                pointHoverRadius: 8
                                            },
                                            @endforeach
                                        ]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                display: true,
                                                position: 'bottom',
                                            },
                                            tooltip: {
                                                backgroundColor: '#fff',
                                                titleColor: '#1e293b',
                                                bodyColor: '#1e293b',
                                                borderColor: '#e9ecef',
                                                borderWidth: 1,
                                                usePointStyle: true
                                            }
                                        },
                                        scales: {
                                            x: {
                                                title: {
                                                    display: true,
                                                    text: "{{__("Date")}}"
                                                },
                                                ticks: {
                                                    autoSkip: true,
                                                    maxTicksLimit: 12
                                                }
                                            },
                                            y: {
                                                title: {
                                                    display: true,
                                                    text: "{{__("Amount")}}"
                                                },
                                                beginAtZero: true,
                                            }
                                        },
                                    }
                                });
                            </script>
                        </div>

                        <div class="row">
                            <br/>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <x-app.footer />
    </main>
</x-app-layout>

<script src="/assets/js/plugins/datatables.js"></script>
<script src="/assets/js/plugins/datatables-override.js?v={{ filemtime(public_path('assets/js/plugins/datatables-override.js')) }}"></script>
<script>
    window.onload = function(e){
        let columnDefs = setColumnDefsAmount(1);
        const dataTableBasic = initializeDataTable("#datatable", 1, columnDefs,
            (row) => row.dataset.active === '1');

        $('#datatable-search').keyup(function () {
            dataTableBasic.search($(this).val()).draw();
        })

        //Remove name order (for fix position order)
        dataTableBasic.on('init.dt', function() {
            $('.dt-column-title').eq(0).trigger('click');
            $('.dt-column-title').eq(0).trigger('click');
        });
    };
</script>
