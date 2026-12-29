<?php
require_once('../config.php');
Class Master extends DBConnection {
	private $settings;
	public function __construct(){
		global $_settings;
		$this->settings = $_settings;
		parent::__construct();
	}
	public function __destruct(){
		parent::__destruct();
	}
	function capture_err(){
		if(!$this->conn->error)
			return false;
		else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
			return json_encode($resp);
			exit;
		}
	}
	function save_category(){
		extract($_POST);
		$data = "";
		$cols = [];
		$vals = [];
		foreach($_POST as $k =>$v){
			if(!in_array($k,array('id','description'))){
				$val_esc = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$val_esc}' ";
				$cols[] = "`{$k}`";
				$vals[] = "'{$val_esc}'";
			}
		}
		if(isset($_POST['description'])){
			$desc_esc = $this->conn->real_escape_string(htmlentities($description));
			if(!empty($data)) $data .=",";
			$data .= " `description`='{$desc_esc}' ";
			$cols[] = "`description`";
			$vals[] = "'{$desc_esc}'";
		}
		$cat_esc = $this->conn->real_escape_string($category);
		$check = $this->conn->query("SELECT * FROM `categories` where `category` = '{$cat_esc}' ".(!empty($id) ? " and id != {$id} " : "")." ")->num_rows;
		if($this->capture_err())
			return $this->capture_err();
		if($check > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = "Category already exist.";
			return json_encode($resp);
			exit;
		}
		if(empty($id)){
			$sql = "INSERT INTO `categories` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ") ";
			$save = $this->conn->query($sql);
		}else{
			$sql = "UPDATE `categories` set {$data} where id = '{$id}' ";
			$save = $this->conn->query($sql);
		}
		if($save){
			$resp['status'] = 'success';
			if(empty($id))
				$this->settings->set_flashdata('success',"New Category successfully saved.");
			else
				$this->settings->set_flashdata('success',"Category successfully updated.");
		}else{
			$resp['status'] = 'failed';
			$resp['err'] = $this->conn->error."[{$sql}]";
		}
		return json_encode($resp);
	}
	function delete_category(){
		extract($_POST);
		$del = $this->conn->query("DELETE FROM `categories` where id = '{$id}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success',"Category successfully deleted.");
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);

	}
	function update_balance($category_id){
		$budget = floatval($this->conn->query("SELECT SUM(amount) as total FROM `running_balance` where `balance_type` = 1 and `category_id` = '{$category_id}' ")->fetch_assoc()['total'] ?? 0);
		$expense = floatval($this->conn->query("SELECT SUM(amount) as total FROM `running_balance` where `balance_type` = 2 and `category_id` = '{$category_id}' ")->fetch_assoc()['total'] ?? 0);
		$balance = $budget - $expense;
		$update  = $this->conn->query("UPDATE `categories` set `balance` = '{$balance}' where `id` = '{$category_id}' ");
		if($update){
			return true;
		}else{
			return $this->conn;
		}
	}
	function save_budget(){
		extract($_POST);
		$_POST['amount'] = str_replace(',','',$_POST['amount']);
		$_POST['remarks'] = htmlentities($_POST['remarks']);
		$data = "";
		$cols = [];
		$vals = [];
		foreach($_POST as $k =>$v){
			if($k == 'id')
				continue;
			$val_esc = $this->conn->real_escape_string($v);
			if(!empty($data)) $data .=",";
			$data .= " `{$k}`='{$val_esc}' ";
			$cols[] = "`{$k}`";
			$vals[] = "'{$val_esc}'";
		}
		$uid = $this->conn->real_escape_string((string)$this->settings->userdata('id'));
		if(!empty($data)) $data .=",";
		$data .= " `user_id`='{$uid}' ";
		$cols[] = "`user_id`";
		$vals[] = "'{$uid}'";
		if(empty($id)){
			$sql = "INSERT INTO `running_balance` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
		}else{
			$sql = "UPDATE `running_balance` set $data WHERE id ='{$id}'";
		}
		$save = $this->conn->query($sql);
		if($save){
			$update_balance =$this->update_balance($_POST['category_id']);
			
			if($update_balance == 1){
				$resp['status'] ='success';
				$this->settings->set_flashdata('success'," Budget successfully saved.");
			}else{
				$resp['status'] = 'failed';
				$resp['error'] = $update_balance;
			}
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn;
		}
		return json_encode($resp);
	}

	function delete_budget(){
		extract($_POST);
		$del = $this->conn->query("DELETE FROM `running_balance` where id = '{$id}'");
		if($del){
			$update_balance =$this->update_balance($category_id);
			if($update_balance == 1){
				$resp['status'] ='success';
				$this->settings->set_flashdata('success',"Budget successfully deleted.");
			}else{
				$resp['status'] = 'failed';
				$resp['error'] = $update_balance;
			}
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function save_expense(){
		extract($_POST);
		$_POST['amount'] = str_replace(',','',$_POST['amount']);
		$_POST['remarks'] = htmlentities($_POST['remarks']);
		$data = "";
		$cols = [];
		$vals = [];
		foreach($_POST as $k =>$v){
			if($k == 'id')
				continue;
			$val_esc = $this->conn->real_escape_string($v);
			if(!empty($data)) $data .=",";
			$data .= " `{$k}`='{$val_esc}' ";
			$cols[] = "`{$k}`";
			$vals[] = "'{$val_esc}'";
		}
		$uid = $this->conn->real_escape_string((string)$this->settings->userdata('id'));
		if(!empty($data)) $data .=",";
		$data .= " `user_id`='{$uid}' ";
		$cols[] = "`user_id`";
		$vals[] = "'{$uid}'";
		if(empty($id)){
			$sql = "INSERT INTO `running_balance` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
		}else{
			$sql = "UPDATE `running_balance` set $data WHERE id ='{$id}'";
		}
		$save = $this->conn->query($sql);
		if($save){
			$update_balance =$this->update_balance($_POST['category_id']);
			
			if($update_balance == 1){
				$resp['status'] ='success';
				$this->settings->set_flashdata('success'," Expense successfully saved.");
			}else{
				$resp['status'] = 'failed';
				$resp['error'] = $update_balance;
			}
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn;
		}
		return json_encode($resp);
	}

	function delete_expense(){
		extract($_POST);
		$del = $this->conn->query("DELETE FROM `running_balance` where id = '{$id}'");
		if($del){
			$update_balance =$this->update_balance($category_id);
			if($update_balance == 1){
				$resp['status'] ='success';
				$this->settings->set_flashdata('success',"Expense successfully deleted.");
			}else{
				$resp['status'] = 'failed';
				$resp['error'] = $update_balance;
			}
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
}

$Master = new Master();
$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
$sysset = new SystemSettings();
switch ($action) {
	case 'save_category':
		echo $Master->save_category();
	break;
	case 'delete_category':
		echo $Master->delete_category();
	break;
	case 'save_budget':
		echo $Master->save_budget();
	break;
	case 'delete_budget':
		echo $Master->delete_budget();
	break;
	case 'save_expense':
		echo $Master->save_expense();
	break;
	case 'delete_expense':
		echo $Master->delete_expense();
	break;
	default:
		// echo $sysset->index();
		break;
}