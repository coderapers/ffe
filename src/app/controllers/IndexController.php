<?php
namespace app\controllers;

use app\framework\acl\annotations\HttpMethods;
use app\framework\db\exceptions\DataDuplicateException;
use app\framework\db\exceptions\ValueRequiredException;
use app\framework\forms\fields\Button;
use app\framework\system\view\MenuGroup;
use app\framework\system\view\MenuItem;
use app\framework\system\web\Controller;
use app\framework\system\web\Cookie;
use app\models\Ticket;

#[MenuGroup('@index', "Main page")]
class IndexController extends Controller {

    #[MenuItem('index', 'Home page')]
    #[HttpMethods(['GET', 'POST'])]
    public function any_index() {
        $isNoScript = isset(\APP->request->cookies['__NO_SCRIPT']);
        return $isNoScript ? $this->noScriptIndex() : view('index');
    }

    public function noScriptIndex() {
        $model = Ticket::create();
        $id = 0;
        $form = $model->getForm();
        $form->appendChild(
            (new Button())->asSubmit()
            ->setCaption(_tr("Send ticket"))
            ->setOnClick(function(Button $button) use ($model, &$id) {
                $data = $button->form->getData();
                try {
                    $model->setFromArray($data)->save();
                    add_notify(_tr('Ticket saved'));
                    $model->reload();
                    $id = $model->getId();
                } catch (ValueRequiredException $ex) {
                    $requiredColumn = $ex->getRequiredColumn();
                    add_notify(_tr("Column '<<0>>' require an value", [$requiredColumn]), 'error');
                } catch (DataDuplicateException $ex) {
                    $duplicatedValue = $ex->getDuplicateValueRepresentation();
                    add_notify(_tr("Record '<<0>>' already exists", [$duplicatedValue]), 'error');
                }
            }))
        ;
        $form->processPostData();
        if ($id > 0) {
            return redirect([static::class, 'any_index']);
        }
        $tickets = Ticket::find();
        return view('noscript_index', ['form' => $form, 'tickets' => $tickets]);
    }

    public function get_noscript(?bool $disable = false) {
        $referer = \APP->request->headers['Referer'] ?? '/';
        $cookie = $disable ? Cookie::delete() : Cookie::withMaxAge('1');
        return redirect($referer)->setCookies('__NO_SCRIPT', $cookie);
    }

}