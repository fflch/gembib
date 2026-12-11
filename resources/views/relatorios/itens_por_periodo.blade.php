@extends('laravel-usp-theme::master')

@section('content')
<div class="container">
  <h3>Itens inseridos por período</h3>

  <form method="POST" action="{{ route('relatorios.itens-por-periodo') }}">
    @csrf
    <div class="row">
      <div class="col-md-4">
        <label for="data_inicio">Data inicial</label>
        <input
          type="date"
          id="data_inicio"
          name="data_inicio"
          class="form-control"
          required
          value="{{ $dataInicio }}">
        @error('data_inicio')
          <div class="text-danger">{{ $message }}</div>
        @enderror
      </div>
      <div class="col-md-4">
        <label for="data_fim">Data final</label>
        <input
          type="date"
          id="data_fim"
          name="data_fim"
          class="form-control"
          required
          value="{{ $dataFim }}">
        @error('data_fim')
          <div class="text-danger">{{ $message }}</div>
        @enderror
      </div>
      <div class="col-md-4 align-self-end">
        <button type="submit" class="btn btn-success">Consultar</button>
      </div>
    </div>
  </form>

  @if($quantidade !== null)
    <div class="alert alert-info mt-4">
      Quantidade de itens inseridos no período: <strong>{{ number_format($quantidade, 0, ',', '.') }}</strong>
    </div>
  @endif
</div>
@endsection
