<?php

namespace App\Services;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\UserProject;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AppHelper
{

    private $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }


    public function isDateSup($thedate, $thedatetocompare)
    {
        return $this->dateCompare($thedate, $thedatetocompare, true);
    }

    public function isDateInf($thedate, $thedatetocompare)
    {
        return $this->dateCompare($thedate, $thedatetocompare, false);
    }

    private function dateCompare($thedate, $thedatetocompare, $direction)
    {
        if (is_string($thedatetocompare) && 'now' == $thedatetocompare) {
            $thedatetocompare = date('Y-m-d H:i:s');
        }

        $thedate = strtotime($thedate->format('Y-m-d H:i:s'));
        $thedatetocompare = strtotime($thedatetocompare);

        if ($thedate > $thedatetocompare) {
            return $direction;
        } else {
            return !$direction;
        }
    }

    public function addMinuteToDate($thedate, $minute)
    {
        return $this->dateOperation($thedate, $minute, 0);
    }

    public function retrieveMinuteToDate($thedate, $minute)
    {
        return $this->dateOperation($thedate, $minute, 1);
    }

    private function dateOperation($thedate, $minute, $direction)
    {
        $interval = new \DateInterval('PT'.$minute.'M');
        $interval->invert = $direction;
        $result = $thedate->add($interval);

        return $result;
    }

    public function isValidUuid( $uuid ) {
        if (!is_string($uuid) || (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid) !== 1)) {
            return false;
        }
        return true;
    }

    public function sumArrays(array $a = [], array $b = []) {
        foreach ($a as $k => $v) {//Iterate along the '$a' array, getting key value pair for every array position
            if(array_key_exists($k, $b)){//Check if '$a' key exist in '$b'
                //If key exist into '$b' array
                if(is_array($v)){//Check if value of key is an array
                    //If value is an array
                    $b[$k] = $this->sumArrays($b[$k],$v);//The function is called itself recursively
                }else{
                    //Otherwise
                    if(is_numeric($v)){
                        $b[$k]+=$v;//Accumulates the '$a' value in '$b' key position
                    }else{
                        $b[$k] =$v;
                    }
                }
            }else{
                //Otherwise
                $b[$k]=$v; //Create key node in '$b'
            }
        }
        //Return merged '$b'
        return $b;
    }

    public function changeKeyArray($a, $key, $alias=null){
        $newa = [];
        foreach ($a as $k => $v) {
            if($alias) $v["@id"] = $alias.$v[$key];
            $newa[$v[$key]] = $v;
        }
        return $newa;
    }


    public function getArrayofEmail($emails, $required=true){
        if($emails == "") return [];
        $emailsTab = explode(",", $emails);
        foreach ($emailsTab as $email) {
           $this->getValidEmail($email);
        }
        return $emailsTab;
    }

    public function getValidEmail($email, $required=true){
           if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
              if($required) throw new BadRequestHttpException($email.' is not valide email');
              return false;
           }
        return $email;
    }

    public function checkEntityId($id, $type, $required = true){
        $entityId = $this->getUuidFromIri($id);
        if (!$entityId) {
            if ($required){
                throw new BadRequestHttpException($type.' is required');
            } else return false;
        }
        $entity = $this->em->getRepository('App:'.$type)->find($entityId);
        if (!$entity) {
            if ($required){
                throw new NotFoundHttpException($type.' is not found');
            } else return false;
        }
        return $entity;
    }

    public function getUuidFromIri($uri){
        if(!isset($uri)){
            return false;
        }

        $uuid = basename($uri);
        if(isset($uuid) && $this->isValidUuid($uuid)){
            return $uuid;
        }
        return false;
    }

    public function isMemberOf($message, $user, $required=true){
        $isMember = false;
        $listUsers = $message->getProject()->getUserProjectByUser($user);
        foreach ($listUsers as $value) {
            if ($value->getUser() == $user && UserProject::STATUS_ACCEPTED == $value->getStatus()) {
                $isMember = true;
            }
        }

        if(!$required) return $isMember;
        if(!$isMember) throw new NotFoundException($user->getFullName().' is not member of project'.$message->getProject()->getLibelle());
    }

    public function utf8_encode_array($tab){

        //echo $tab[0]['email'];

        foreach ($tab as $key=>$items) {
            foreach ($items as $key2=>$item) {
                $items[$key2] = $this->utf8_encode($item);
            }
           $tab[$key] = $items;
        }

        return $tab;
    }

    public function utf8_encode($val, $trim=false, $lower=false){
        $res = utf8_encode($val);
        if($trim && $res) $res = trim($res);
        if($lower && $res) $res = strtolower($res);
        return $res;
    }


}
