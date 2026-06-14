<?php
require_once '../../config.php';

header('Content-Type: application/json; charset=utf-8');

$response = ['success' => false, 'message' => ''];

try {
  $user = new User();
  $currentUser = $user->getCurrentUser();

  if (!$currentUser || $currentUser['user_type'] !== 'admin') {
    throw new Exception('Доступ запрещен');
  }

  if (empty($_POST['city_name'])) {
    throw new Exception("Поле 'Название города' обязательно");
  }

  $city_name = trim($_POST['city_name']);
  $region = !empty($_POST['region']) ? trim($_POST['region']) : null;
  $country = !empty($_POST['country']) ? trim($_POST['country']) : 'Россия';

  if (mb_strlen($city_name) > 100) {
    throw new Exception('Название города не должно превышать 100 символов');
  }

  if (mb_strlen($city_name) < 2) {
    throw new Exception('Название города должно содержать минимум 2 буквы');
  }

  if (!preg_match('/^[А-ЯЁ][а-яёА-ЯЁa-zA-Z\s\-]+$/u', $city_name)) {
    throw new Exception('Название города должно начинаться с заглавной буквы и содержать только буквы, пробелы и дефисы');
  }

  if ($region !== null && !preg_match('/^[А-ЯЁA-Z][а-яёА-ЯЁa-zA-Z\s\-]+$/u', $region)) {
    throw new Exception('Регион должен начинаться с заглавной буквы и содержать только буквы, пробелы и дефисы');
  }

  if (!preg_match('/^[А-ЯЁA-Z][а-яёА-ЯЁa-zA-Z\s\-]+$/u', $country)) {
    throw new Exception('Страна должна начинаться с заглавной буквы и содержать только буквы, пробелы и дефисы');
  }

  $db = new Database();

  $existing = $db->fetchOne("SELECT city_id FROM cities WHERE city_name = ?", [$city_name]);
  if ($existing) {
    throw new Exception('Город с таким названием уже существует');
  }

  $cityData = [
    'city_name' => $city_name,
    'region' => $region,
    'country' => $country,
    'is_active' => 1
  ];

  $city_id = $db->insert('cities', $cityData);

  $response = [
    'success' => true,
    'message' => 'Город успешно добавлен',
    'city_id' => $city_id
  ];

} catch (Exception $e) {
  $response = [
    'success' => false,
    'message' => $e->getMessage()
  ];
  http_response_code(400);
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
