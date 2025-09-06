<?php
// includes/head.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Fitness Center</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    * {
      box-sizing: border-box;
    }
    
    body {
      margin: 0;
      padding: 0;
      background-color: #fafaf5; /* Even lighter background */
      color: #2c2c2c;
      font-family: 'Segoe UI', sans-serif;
      overflow-x: hidden;
      transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
    }
    
    h1, h2, h3, h4, h5, h6 {
      color: #000000; /* Black headings */
      margin: 0 0 15px 0;
    }
    
    /* Specific styling for h2 headings in admin pages */
    h2 {
      color: #000000 !important;
      margin-top: 45px !important;
      margin-bottom: 18px !important;
      font-weight: 600;
      letter-spacing: 0.5px;
    }
    
    a {
      color: #FFB300;
      text-decoration: none;
      transition: all 0.3s ease;
    }
    
    a:hover {
      color: #FFC107;
      transform: translateY(-1px);
    }
    
    .main-content {
      padding: 20px;
      margin-left: 240px;
      transition: margin-left 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
      min-height: calc(100vh - 90px);
      background-color: #fafaf5; /* Even lighter background */
    }

    .section-title {
      font-size: 22px;
      margin-bottom: 15px;
      color: #FFB300;
      font-weight: 600;
    }

    .btn-add, .btn-submit, .btn-edit, .btn-delete {
      background-color: #FFB300;
      color: #0f0f0f;
      padding: 8px 14px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      margin-bottom: 15px;
      transition: all 0.3s ease;
      font-weight: 500;
    }

    .btn-add:hover, .btn-submit:hover {
      background-color: #FFC107;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(255, 179, 0, 0.3);
    }
    
    .btn-edit { 
      background-color: #FF9800; 
      color: #0f0f0f;
    }
    
    .btn-edit:hover {
      background-color: #FF8F00;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(255, 152, 0, 0.3);
    }
    
    .btn-delete { 
      background-color: #F44336; 
      color: #fff; 
    }
    
    .btn-delete:hover {
      background-color: #D32F2F;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(244, 67, 54, 0.3);
    }

    .form-dark input,
    .form-dark select,
    .form-dark textarea {
      width: 100%;
      padding: 10px;
      background: #1a1a1a;
      border: 1px solid #FFB30044;
      color: #e0e0e0;
      margin-bottom: 15px;
      border-radius: 4px;
      transition: all 0.3s ease;
    }
    
    .form-dark input:focus,
    .form-dark select:focus,
    .form-dark textarea:focus {
      outline: none;
      border-color: #FFB300;
      box-shadow: 0 0 0 2px rgba(255, 179, 0, 0.2);
      transform: translateY(-1px);
    }

    .styled-table {
      width: 100%;
      border-collapse: collapse;
      background-color: #1a1a1a;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    }

    .styled-table th,
    .styled-table td {
      border: 1px solid #FFB30022;
      padding: 12px;
      transition: background-color 0.3s ease;
    }
    
    .styled-table tr:hover {
      background-color: rgba(255, 179, 0, 0.05);
    }

    .styled-table th {
      background-color: #FFB30015;
      color: #FFB300;
      font-weight: 600;
    }
    
    /* Collapsed sidebar adjustments */
    body.sidebar-collapsed .main-content {
      margin-left: 80px;
    }
    
    /* Mobile responsive */
    @media (max-width: 768px) {
      .main-content {
        margin-left: 0;
        padding: 15px;
      }
      
      body.sidebar-collapsed .main-content {
        margin-left: 0;
      }
      
      .styled-table {
        font-size: 14px;
      }
      
      .styled-table th,
      .styled-table td {
        padding: 8px;
      }
      
      .btn-add, .btn-submit, .btn-edit, .btn-delete {
        padding: 10px 16px;
        font-size: 14px;
      }
    }
    
    @media (max-width: 480px) {
      .main-content {
        padding: 10px;
      }
      
      .section-title {
        font-size: 20px;
      }
      
      .styled-table {
        font-size: 12px;
      }
      
      .styled-table th,
      .styled-table td {
        padding: 6px;
      }
    }
  </style>
</head>
<body>
