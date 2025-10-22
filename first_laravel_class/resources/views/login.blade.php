@extends('nav')

@section('content')
    <div>
        <form action="/register" method="post">
            @csrf
            <div class="justify-center row max-w-md mx-auto shadow-lg p-4 items-center mt-10">
                <h4 class="text-center py-2 font-semibold"> Login Form</h4>
                @if (isset($message))
                <span class="text-green-900 font-mono">{{$message}}</span>
                @endif
                <div class="mb-2">
                    <label for="name" class="my-3">Email Address</label>
                    <input type="email" name="email" class="p-2 w-full rounded-md border border-gray-300"
                        placeholder="Enter your Email Address">
                </div>
                <div class="mb-2">
                    <label for="name" class="my-3">Password </label>
                    <input type="password" name="password" class="p-2 w-full rounded-md border border-gray-300"
                        placeholder="Enter your Password">
                </div>
                <div class="my-3">
                    <button type="submit"
                        class="bg-slate-900 py-2 px-5 items-center text-white rounded-lg justify-content-end">Sign in</button>
                </div>
            </div>
        </form>
    </div>
@endsection


{{-- CSRF - Cross Site Resource Forgery : It Use to send something from one Route to another Route--}}