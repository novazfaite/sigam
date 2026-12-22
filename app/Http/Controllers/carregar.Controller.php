<?php


// public function carregar(Request $request):JsonResponse{

//     $html='';
//     if ($request->has('nivelpret') && $request->has('objecto') && $request->has('edicao') && $request->has('ano')) {

//         if (strtolower($request->objecto)=='estudante') {
//            $sql="SELECT distinct Curso, EdiCursoStamp from EdiCurso where Nivel = '" . $request->nivelpret . "'
//              and Format(Convert(int, edicao),'00') = Format(Convert(int, ".$request->edicao."),'00') and
//              year(AnoAcad)= " . $request->ano . " and objecto='".$request->objecto."'";

//             $result = DB::select($sql);
//              if (count($result) > 0) {
//                 $html.='<option value="">Selecione o curso pretendido</option>';
//                 foreach ($result as $re) {
//                     $html.= '<option value=' . $re->EdiCursoStamp . '>' . $re->Curso . '</option>';
//                 }
//             } else {
//                 $html.='<option>Cursos não encontrados!</option>';
//             }

//         }elseif (strtolower($request->objecto)=='docente') {
//             $result = DB::select("SELECT distinct Disciplina, EdiCursoStamp from EdiCurso where Nivel = '" . $request->nivelpret . "'
//             and Format(Convert(int, edicao),'00') = Format(Convert(int, ".$request->edicao."),'00') and year(AnoAcad)= " . $request->ano . " and objecto='".$request->objecto."'");
//             if (count($result) > 0) {
//                  $html.='<option value="">Selecione a disciplina</option>';
//                 foreach ($result as $re) {
//                     $html.= '<option value=' . $re->EdiCursoStamp . '>' . $re->Disciplina . '</option>';
//                 }
//             } else {
//                 $html.= '<option>Disciplinas não encontrados!</option>';
//             }
//         }

//     } elseif($request->has('nivelalicionar') && $request->has('edicao') && $request->has('ano') && $request->has('objecto')){
//         $result = DB::select("SELECT distinct Periodo, EdiCursoStamp from
//         EdiCurso where Disciplina in (select disciplina from edicurso where
//         nivel= '" . $request->nivelalicionar . "')
//         and Format(Convert(int, edicao),'00') = Format(Convert(int, ".$request->edicao."),'00')
//         and YEAR(AnoAcad) = " . $request->ano . " and objecto='".$request->objecto."'");
//         if (count($result) > 0) {
//             $html.='<option value="">Selecione o períodooo</option>';
//             foreach ($result as $re) {
//                 $html.= '<option value=' . $re->EdiCursoStamp . '>' . $re->Periodo . '</option>';
//             }
//         } else {
//             $html.= '<option>Períodos não encontrados!</option>';
//         }
//     }
//     elseif($request->has('periodpret') && $request->has('edicao') && $request->has('ano') ){
//         $result = DB::select("SELECT distinct Disciplina, EdiCursoStamp from
//         edicurso where objecto='".session('objecto')."' and
//         nivel='".session('nivelalicionar')."' and
//         periodo=(select top 1 periodo from edicurso where EdiCursoStamp='$request->periodpret' and Format(Convert(int, edicao),'00') = Format(Convert(int, ".$request->edicao."),'00')
//          and year(anoacad)=$request->ano");
//         if (count($result) > 0) {
//             $html.= '<option value="">Selecione a Disciplina</option>';
//             foreach ($result as $re) {
//                 $html.= '<option value=' . $re->EdiCursoStamp . '>' . $re->Disciplina . '</option>';
//             }
//         } else {
//             $html.= '<option>Disciplinas não encontrados!</option>';
//         }
//     }
//     elseif($request->has('cpret') && $request->has('edicao') && $request->has('ano')) {

//         $result = DB::select("SELECT distinct Periodo, EdiCursoStamp, nivel from EdiCurso
//         where EdiCursoStamp = '" . $request->cpret . "' and Format(Convert(int, edicao),'00') = Format(Convert(int, ".$request->edicao."),'00')
//         and YEAR(AnoAcad) = '" . $request->ano . "'");


//         if (count($result) > 0) {
//             $html.= '<option value="">Selecione a Período</option>';
//             foreach ($result as $re) {
//                 $html.= '<option value=' . $re->EdiCursoStamp . '>' . $re->Periodo . '</option>';
//             }
//         } else {
//             $html.= '<option>Períodos não encontrados!</option>';
//         }



//         /* if (str_contains(strtoupper($result[0]->nivel), 'LICENCIATURA')) {
//             $html .= '<div class="row">' .
//                 '<div class="col-sm-12 col-md-6">' .
//                 '<label for="">Documento de identificação</label>' .
//                 '<input type="file" name="arquivo[]" id="" class="form-control" accept="pdf" required>' .

//                 '</div>' .
//                 '<div class="col-sm-12 col-md-6">' .
//                 '<label for="">Cetificado</label>' .
//                 '<input type="file" name="arquivo[]" id="" class="form-control" accept="pdf" required>' .

//                 '</div>' .
//                 '</div>';
//         } else {


//             if (str_contains(strtolower($result[0]->Curso), 'mestrado em defesa e seguran')) {
//                 $html .= '<div class="row">' .
//                     '<div class="col-sm-12 col-md-3">' .
//                     '<label for="">Documento de identificação</label>' .
//                     '<input type="file" name="arquivo[]" id="" class="form-control" accept="pdf" required>' .
//                     '</div>' .

//                     '<div class="col-sm-12 col-md-3">' .
//                     '<label for="">Cetificado</label>' .
//                     '<input type="file" name="arquivo[]" id="" class="form-control" accept="pdf" required>' .
//                     '</div>' .

//                     '<div class="col-sm-12 col-md-3">' .
//                     '<label for="">Curriculum Vitae - máximo 3 págnas</label>' .
//                     '<input type="file" name="arquivo[]" id="" class="form-control" accept="pdf" required>' .
//                     '</div>' .

//                     '<div class="col-sm-12 col-md-3">' .
//                     '<label for="">Declaração de efectividade da Unidade</label>' .
//                     '<input type="file" name="arquivo[]" id="" class="form-control" accept="pdf" required>' .
//                     '</div>' .
//                     '</div>';
//             } else {
//                 $html .= '<div class="row">' .
//                     '<div class="col-sm-12 col-md-4">' .
//                     '<label for="">Documento de identificação</label>' .
//                     '<input type="file" name="arquivo[]" id="" class="form-control" accept="pdf" required>' .

//                     '</div>' .
//                     '<div class="col-sm-12 col-md-4">' .
//                     '<label for="">Cetificado</label>' .
//                     '<input type="file" name="arquivo[]" id="" class="form-control" accept="pdf" required>' .

//                     '</div>' .
//                     '<div class="col-sm-12 col-md-4">' .
//                     '<label for="">Curriculum Vitae - máximo 3 págnas</label>' .
//                     '<input type="file" name="arquivo[]" id="" class="form-control" accept="pdf" required>' .
//                     '</div>' .
//                     '</div>';
//             }
//         } */

//     }
//     elseif($request->has('pais_nasc') ) {
//         $result = Provinces::where('paisstamp',"'".$request->pais_nasc."'")->get();

//         if (count($result) > 0) {
//             $html.= '<option value="">Selecione a Provícia</option>';
//             foreach ($result as $re) {
//                 $html.= '<option value=' . $re->provinciaStamp . '>' . $re->descicao . '</option>';
//             }
//         } else {
//             $html.= '<option>Províncias não encontrados!</option>';
//         }
//     }
//     elseif($request->has('pais_inst') ) {
//         $result = Provinces::where('paisstamp',"'".$request->pais_inst."'")->get();

//         if (count($result) > 0) {
//             $html.= '<option value="">Selecione a Provícia</option>';
//             foreach ($result as $re) {
//                 $html.= '<option value=' . $re->provinciaStamp . '>' . $re->descicao . '</option>';
//             }
//         } else {
//             $html.= '<option>Províncias não encontrados!</option>';
//         }
//     }


//     /* $cid = $request->post('cid');
//     $sid = $request->post('sid');
//     $nacad = $request->post('nacad');
//     $proinstituicao = $request->post('proinstituicao'); */
//     elseif ($request->has('nacad')) {
//         if ($request->nacad == 'Médio ou equivalente') {
//             $result = DB::select("SELECT distinct Nivel, BuscaStamp, convert(int,Termino) termino, convert(int, GETDATE()) actual from
//             EdicaoPrecadastro where Nivel not in ('Mestrado', 'Pós-Graduação', 'Doutoramento') and convert(int,Termino)>= convert(int, GETDATE()) and Format(Convert(int,Descricao),'00') LIKE '%" . session('edicao') . "%' and AnoAcad like '%" . session('ano') . "%'");
//         }
//         elseif ($request->nacad == 'Básico ou equivalente') {
//             $result = DB::select("SELECT distinct Nivel, BuscaStamp, convert(int,Termino) termino, convert(int, GETDATE()) actual from
//             EdicaoPrecadastro where Nivel not in ('Licenciatura','Mestrado', 'Pós-Graduação', 'Doutoramento') and convert(int,Termino)>= convert(int, GETDATE()) and Format(Convert(int,Descricao),'00') LIKE '%" . session('edicao') . "%' and AnoAcad like '%" . session('ano') . "%'");
//         }
//         elseif ($request->nacad == 'Licencuatura') {
//             $result = DB::select("SELECT distinct Nivel, BuscaStamp, convert(int,Termino) termino, convert(int, GETDATE()) actual from
//             EdicaoPrecadastro where Nivel not in ('Doutoramento') and convert(int,Termino)>= convert(int, GETDATE()) and Format(Convert(int,Descricao),'00') LIKE '%" . session('edicao') . "%' and AnoAcad like '%" . session('ano') . "%'");
//         }
//          else {
//             $sql="SELECT distinct Nivel, BuscaStamp, convert(int,Termino) termino, convert(int, GETDATE()) actual from
//             EdicaoPrecadastro where  convert(int,Termino)>= convert(int, GETDATE())  and Format(Convert(int,Descricao),'00') LIKE '%"
//              . session('edicao') . "%' and AnoAcad like '%" . session('ano') . "%'";
//             $result = DB::select($sql);
//         }
//         if (count($result) > 0) {
//             $html.= '<option value="">Selecione o nível pretendido</option>';
//             foreach ($result as $re) {
//                 $html.= '<option value=' . $re->BuscaStamp . '>' . $re->Nivel . '</option>';
//             }
//         } else {
//             $html.= '<option>Níveis não encontrados!</option>';
//         }

//     } elseif ($request->has('proinstituicao')) {
//         $result = DB::select("SELECT i.descricao,instituicaoStamp  FROM  Instituicao i inner join
//         Provincia p on i.provincia=p.descricao where p.provinciaStamp='" . $request->proinstituicao . "' ORDER BY descricao");
//         if (count($result) > 0) {
//             $html.='<option value="">Selecione a instituição</option>';
//             foreach ($result as $re) {
//                 $html.= '<option value=' . $re->instituicaoStamp . '>' . $re->descricao . '</option>';
//             }
//         } else {
//             $html.= '<option>Instituições não encontradas!</option>';
//         }
//     } else if ($request->has('email')) {
//         $p = Pe::where('email',)->get()->first();
//         $p = DB::select("SELECT count(*) nn from pe where email = '" . $request->post('email') . "'");
//         $html.= $p[0]->nn;
//     }

//     return response()->json([
//         'status'=>true,
//         'message'=>$html
//     ], 200);
//     die();
// }
