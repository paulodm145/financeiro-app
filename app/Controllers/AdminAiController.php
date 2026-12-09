<?php
namespace App\Controllers;
use App\Core\Auth;use App\Core\InstallState;use App\Core\View;use App\Http\Flash;use App\Http\Redirect;use App\Services\AI\AiSettingsService;use App\Services\AI\FinanceAiService;
final class AdminAiController
{
 private AiSettingsService $settings;private FinanceAiService $finance;
 public function __construct(){$user=Auth::user();$tenant=Auth::tenantId();$userId=isset($user['id'])?(int)$user['id']:null;$this->settings=new AiSettingsService(null,$tenant);$this->finance=new FinanceAiService(null,null,$tenant,$userId);}
 public function index():void{View::render('admin/ai-assistant',['title'=>'Assistente IA | Financeiro','user'=>Auth::user(),'tenant'=>Auth::tenant(),'pendingCount'=>(new InstallState(dirname(__DIR__,2)))->pendingCount(),'isTenantAdmin'=>in_array(Auth::tenant()['role']??'', ['owner','admin'],true),'aiSettings'=>$this->settings->data()]+$this->finance->data());}
 public function saveSettings():void{$result=$this->settings->save($_POST);if($result->isOk())Flash::success('Configuração da IA salva com segurança.');else Flash::error((string)$result->message());Redirect::to('/admin/ia');}
 public function testConnection():void{$result=$this->settings->testConnection();if($result->isOk())Flash::success('Conexão com o provedor de IA validada.');else Flash::error((string)$result->message());Redirect::to('/admin/ia');}
 public function suggest(string $uuid):void{$result=$this->finance->suggest($uuid);if($result->isOk()){$data=$result->data();Flash::success(($data['status']??'')==='no_suggestion'?'A IA não encontrou uma categoria adequada.':'Sugestão criada. Confira a justificativa antes de aplicar.');}else Flash::error((string)$result->message());Redirect::to('/admin/ia');}
 public function apply(string $uuid):void{$result=$this->finance->apply($uuid);if($result->isOk())Flash::success('Categoria aplicada após sua confirmação.');else Flash::error((string)$result->message());Redirect::to('/admin/ia');}
 public function reject(string $uuid):void{$result=$this->finance->reject($uuid);if($result->isOk())Flash::success('Sugestão rejeitada. Nenhum lançamento foi alterado.');else Flash::error((string)$result->message());Redirect::to('/admin/ia');}
}
