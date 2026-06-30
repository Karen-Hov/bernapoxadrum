@extends('layouts.AdminLayouts.index')

@section('styles')

@endsection

@section('content')
    <div id="breadcrumb"><a href="{{url('my_admin/')}}">Գլխավոր </a>/ <a href="{{url('my_admin/categories/')}}">Կատեգորիա </a> / <a href="#">Ավելացնել  </a></div>

    <section class="content">
        <div class="row">
            <div class="col-12">
                <div class="col-12 col-sm-6">
                    <h3>Ավելացնել</h3>
                    <div class="card card-primary card-outline card-tabs">
                        <div class="card-header p-0 pt-1 border-bottom-0">
                            @include('admin.partials.lang-tabs')
                        </div>
                        @include('admin.partials.validation-errors')
                        <form class="form-horizontal" method="post" action="{{route('categories.store')}}" >
                            @csrf
                            @method('POST')

                                                    <div class="tab-content" id="custom-tabs-three-tabContent">
                        @foreach(config('lang') as $lang)

                                <div class="tab-pane fade @if($loop->first) show active  @endif" id="tab_{{$loop->index}}"
                                     role="tabpanel">
                                    <div class="card-body">
                                    <div class="form-group">
                                        <label>Վերնագիր *</label>
                                        <input type="text" name="title_{{$lang['code']}}" class="form-control"
                                               value="{{old('title_'.$lang['code'])}}">
                                        @if ($errors->has('title_'.$lang['code']))
                                            <span class="valid-error">{{ $errors->first('title_'.$lang['code']) }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                                                    </div>
                        {{--                            </div>--}}
                            <input type="hidden" name="translate" value="category">
                        <div class="card-body">
                            <button type="submit" class="btn btn-primary" data-toggle="modal"
                                    data-target="#modal-primary">
                                Ավելացնել
                            </button>
                        </div>
                        <!-- /.card -->
                        </form>
                    </div>
                </div>
            </div>
            <!-- /.col -->
        </div>
        <!-- /.row -->
    </section>

@endsection

@section('scripts')
    @include('admin.partials.form-submit-script')

@endsection
