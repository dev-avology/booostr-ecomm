@extends('layouts.backend.app')

@push('css')
<!-- CSS Libraries -->
  <link rel="stylesheet" href="{{ asset('admin/plugins/dropzone/dropzone.css') }}">
@endpush

@section('title','Dashboard')

@section('content')


<section class="section">
   {{-- section title --}}
   <div class="section-header">
      <a href="{{ url('seller/category') }}" class="btn btn-primary mr-2">
      <i class="fas fa-arrow-left"></i>
      </a>
      <h1>{{ __('Edit Category') }}</h1>
   </div>

   <x-storenotification></x-storenotification>

   {{-- /section title --}}
   <div class="row">
      <div class="col-lg-12">
         <form class="ajaxform" method="post" action="{{ route('seller.category.update',$info->id) }}">
            @csrf
            @method("PUT")
            <div class="row" style="display:none">
               {{-- left side --}}
               <div class="col-lg-5">
                  <strong>{{ __('Image') }}</strong>
                  <p>{{ __('Upload your category image here') }}</p>
               </div>
               {{-- /left side --}}
               {{-- right side --}}
               <div class="col-lg-7">
                  <div class="card">
                     <div class="card-body">
                        {{mediasection([
                        'value'=>$info->preview->content ?? '',
                        'preview'=> $info->preview->content ?? 'admin/img/img/placeholder.png'
                        ])}}
                     </div>
                  </div>
               </div>
               {{-- /right side --}}
            </div>
            <div class="row" style="display:none">
               {{-- left side --}}
               <div class="col-lg-5">
                  <strong>{{ __('Category Icon') }}</strong>
                  <p>{{ __('Upload your category icon image here') }}</p>
               </div>
               {{-- /left side --}}
               {{-- right side --}}
               <div class="col-lg-7">
                  <div class="card">
                     <div class="card-body">
                       {{mediasection([
                       'preview_class'=>'category_icon',
                       'input_id'=>'category_icon',
                       'input_class'=>'icon_image',
                       'input_name'=>'icon',
                       'value'=>$info->icon->content ?? '',
                       'preview'=> $info->icon->content ?? 'admin/img/img/placeholder.png'
                       ])}}
                     </div>
                  </div>
               </div>
               {{-- /right side --}}
            </div>
            <div class="row">
               {{-- left side --}}
               <div class="col-lg-5">
                  <strong>{{ __('Information') }}</strong>
                  <p>{{ __('Edit your category details and necessary information from here') }}</p>
               </div>
               {{-- /left side --}}
               {{-- right side --}}
               <div class="col-lg-7">
                  <div class="card">
                     <div class="card-body">
                        <div class="from-group row mb-2">
                           <label for="" class="col-lg-12">{{ __('Name') }} : </label>
                           <div class="col-lg-12">
                              <input value="{{ $info->name }}" type="text" name="name" class="form-control" placeholder="Enter Category Name">
                           </div>
                        </div>
                        <div class="from-group row mb-2">
                           <label for="" class="col-lg-12">{{ __('Slug') }} : </label>
                           <div class="col-lg-12">
                              <input value="{{ $info->slug }}" type="text" name="slug" class="form-control" placeholder="Enter Category Slug">
                           </div>
                        </div>
                        <div class="from-group row mb-2">
                           <label for="" class="col-lg-12">Parent Category : </label>
                           <div class="col-lg-12">
                              <select name="category_id"  class="form-control">
                                  <option value="">{{ __('Select Parent Category') }}</option>
                                  {{NastedCategoryList('category',$info->category_id,$info->id)}}
                              </select>
                           </div>
                           <span class="pl-3" style="font-size:12px;">(if category is a top level (parent) category - do not select anything)</span>
                        </div>

                     
                        @php
                           $selectedCategoryType = $info->category_type ?? 'STORE_SALES';
                        @endphp
                        <div class="from-group row mb-2">
                           <label for="category_type" class="col-lg-12">{{ __('Category Type') }} : </label>
                           <div class="col-lg-12">
                              <select name="category_type" id="category_type" class="form-control">
                                 <option value="STORE_SALES" @if($selectedCategoryType === 'STORE_SALES') selected @endif>{{ __('Store Sales') }}</option>
                                 <option value="RENTAL" @if($selectedCategoryType === 'RENTAL') selected @endif>{{ __('Rental') }}</option>
                              </select>
                           </div>
                        </div>
                        <div id="rental_category_fields" style="{{ $selectedCategoryType === 'RENTAL' ? '' : 'display:none;' }}">
                           <div class="from-group row mb-2">
                              <label for="target_school" class="col-lg-12">{{ __('Target School') }} : </label>
                              <div class="col-lg-12">
                                 <input type="text" name="target_school" id="target_school" value="{{ $info->target_school ?? '' }}" class="form-control" placeholder="Enter Target School / Campus">
                              </div>
                           </div>
                           <div class="from-group row mb-2">
                              <label for="term_start_date" class="col-lg-12">{{ __('Term Start Date') }} : </label>
                              <div class="col-lg-12">
                                 <input type="date" name="term_start_date" id="term_start_date" value="{{ $info->term_start_date ?? '' }}" class="form-control">
                              </div>
                           </div>
                           <div class="from-group row mb-2">
                              <label for="term_end_date" class="col-lg-12">{{ __('Term End Date') }} : </label>
                              <div class="col-lg-12">
                                 <input type="date" name="term_end_date" id="term_end_date" value="{{ $info->term_end_date ?? '' }}" class="form-control">
                              </div>
                           </div>
                           <div class="from-group row mb-2">
                              <label for="booostr_form_id" class="col-lg-12">{{ __('Rental Agreement Form') }} : </label>
                              <div class="col-lg-12">
                                 <select name="booostr_form_id" id="booostr_form_id" class="form-control">
                                    <option value="">{{ __('Standard Instrument Rental Agreement (Default)') }}</option>
                                 </select>
                              </div>
                           </div>
                        </div>
                        <div class="from-group row mb-2">
                           <label for="" class="col-lg-12">Show : </label>
                           <div class="col-lg-12">
                              @php $show_option = array('all'=>'All','ecommerse_only'=>'Ecommerce Only','pos_only'=>'POS Only'); @endphp
                              <select name="cat_show_on" class="form-control">
                                 @if(!empty($info->show_on)) 
                                 @foreach($show_option as $key=>$val)
                                 <option @if($info->show_on->content == $key) selected @endif value="{{$key}}">{{$val}}</option>
                                 @endforeach
                                 @else
                                 @foreach($show_option as $key=>$val)
                                 <option value="{{$key}}">{{$val}}</option>
                                 @endforeach

                                 @endif

                              </select>
                           </div>
                        </div>

                        <div class="from-group row mb-2">
                           <label for="" class="col-lg-12">Description : </label>
                           <div class="col-lg-12">
                              <textarea  name="description" class="form-control h-150">{{ $info->description->content ?? '' }}</textarea>
                           </div>
                        </div>
                        <div class="from-group row mb-2">
                        <label for="" class="col-lg-12">{{ __('Is Featured ?') }} : </label>
                        <div class="col-lg-12">
                           <select name="featured"  class="form-control">
                              <option value="1" @if($info->featured == 1) selected @endif>{{ __('Yes') }}</option>
                              <option value="0" @if($info->featured == 0) selected @endif>{{ __('No') }}</option>
                           </select>
                        </div>
                     </div>
                      <div class="from-group row mb-2">
                        <label for="" class="col-lg-12">{{ __('Add to menu ?') }} : </label>
                        <div class="col-lg-12">
                           <select name="menu_status"  class="form-control">
                              <option value="1" @if($info->menu_status == 1) selected @endif>{{ __('Yes') }}</option>
                              <option value="0" @if($info->menu_status == 0) selected @endif>{{ __('No') }}</option>
                           </select>
                        </div>
                     </div>
                        <div class="row">
                           <div class="col-lg-12">
                              <input type="hidden" name="type" value="{{ $info->type }}">
                              <button class="btn btn-primary basicbtn" type="submit">Save</button>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
         </form>
      </div>
   </div>
</section>
{{ mediasingle() }} 
@endsection

@push('script')
 <!-- JS Libraies -->
<script src="{{ asset('admin/plugins/dropzone/dropzone.min.js') }}"></script>
<!-- Page Specific JS File -->
<script src="{{ asset('admin/plugins/dropzone/components-multiple-upload.js') }}"></script>
<script src="{{ asset('admin/js/media.js') }}"></script>
<script>
   (function () {
      function toggleRentalFields() {
         var isRental = $('#category_type').val() === 'RENTAL';
         $('#rental_category_fields').toggle(isRental);
      }
      $(document).on('change', '#category_type', toggleRentalFields);
      $(document).ready(toggleRentalFields);
   })();
</script>
@endpush


