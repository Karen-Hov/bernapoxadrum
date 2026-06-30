@extends('layouts.AdminLayouts.index')

@section('styles')
    @include('admin.partials.datatable-styles')
@endsection

@section('content')

    <section class="content">
        <div class="row">
            <div class="col-8">
                <div class="card-body flex-center">
                    <a href="{{route('submenu.create')}}"> <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modal-primary">
                            Ավելացնել </button></a>

                </div>
                <!-- /.card -->

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Ենթամենու</h3>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">
                        <table id="example2_1" class="table table-bordered table-striped" style="">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Վերնագիր</th>
                                <th>Ծառայություններ</th>
                                <th>Գին</th>
                                <th>Գործողություն</th>
                            </tr>
                            </thead>
                            <tbody>
                            @if($submenu)
                                @foreach($submenu as $item)
                            <tr>
                                <td>{{$item->id}}</td>
                                <td>{{$item->translate[0]->title}}</td>
                                <td> {{isset($item->menu[0]->translate[0]->title)?Str::limit($item->menu[0]->translate[0]->title,50):''}}</td>
                                <td>{{$item->price}}</td>
                                <td class="project-actions text-right">

                                    <a class="btn btn-info btn-sm"
                                       href="{{route('submenu.edit',$item->id)}}">
                                        <i class="fas fa-pencil-alt">
                                        </i>
                                        Խմբագրել
                                    </a>
                                    <a class="btn btn-danger btn-sm"
                                       onclick="deleteItem(this,'{{route('submenu.destroy',$item->id)}}', 'DELETE')">
                                        <i class="fas fa-trash">
                                        </i>
                                        Ջնջել
                                    </a>
                                </td>

                            </tr>
                            @endforeach
                                @endif
                            </tbody>

                        </table>
                    </div>
                    <!-- /.card-body -->
                </div>


                <!-- /.card -->
            </div>
            <!-- /.col -->
        </div>
        <!-- /.row -->
    </section>

@endsection

@section('scripts')
    @include('admin.partials.datatable-scripts', ['order' => 'asc'])
@endsection
