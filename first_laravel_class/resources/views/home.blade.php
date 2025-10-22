@extends('nav')

@section('content')
    <div>
        <h1 class="mt-2 text-center  font-bold text-2xl text-slate-900"> Welcome to Laravel Class Movic </h1>
        <form action="/register" method="post">
            @csrf
            <div class="justify-center row max-w-md mx-auto shadow-lg p-4 items-center mt-10">
                <h4 class="text-center py-2 font-semibold"> Registration Form</h4>
                @if (isset($message))
                <span class="{{$status?'text-green-900':'text-red-500'}} font-mono">{{$message}}</span>
                @endif
                <div class="mb-2">
                    <label for="name" class="my-3">Full Name</label>
                    <input type="text" name="full_name" class="p-2 w-full rounded-md border border-gray-300"
                        placeholder="Enter you Full Name">
                        @if ($errors->get('full_name'))
                            <div class="text-sm text-red-500">{{$errors->first('full_name')}}</div>
                        @endif
                </div>
                <div class="mb-2">
                    <label for="name" class="my-3">Email Address</label>
                    <input type="email" name="email" class="p-2 w-full rounded-md border border-gray-300"
                        placeholder="Enter your Email Address">
                        @if ($errors->get('email'))
                        <div class="text-sm text-red-500">{{$errors->first('email')}}</div>
                    @endif
                </div>
                <div class="mb-2">
                    <label for="name" class="my-3">Phone Number</label>
                    <input type="tel" name="phoneNumber" class="p-2 w-full rounded-md border border-gray-300"
                        placeholder="tel: +234 90 .....">
                        @if ($errors->get('phoneNumber'))
                        <div class="text-sm text-red-500">{{$errors->first('phoneNumber')}}</div>
                    @endif
                </div>
                <div class="mb-2">
                    <label for="name" class="my-3">Password </label>
                    <input type="text" name="password" class="p-2 w-full rounded-md border border-gray-300"
                        placeholder="Enter your Password">
                        @if ($errors->get('password'))
                        <div class="text-sm text-red-500">{{$errors->first('password')}}</div>
                    @endif
                </div>
                <div class="my-3">
                    <button type="submit"
                        class="bg-slate-900 py-2 px-5 items-center text-white rounded-lg justify-content-end">Register</button>
                </div>
            </div>
        </form>
    </div>
@endsection


{{-- CSRF - Cross Site Resource Forgery : It Use to send something from one Route to another Route--}}