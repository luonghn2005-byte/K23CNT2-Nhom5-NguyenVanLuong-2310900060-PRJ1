<?php

namespace App\Http\Controllers;

use App\Models\GioHang;
use App\Models\SanPham;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// MBA_GioHangController - gio hang (yeu cau dang nhap customer)
class MBA_GioHangController extends BoDieuKhien
{
    // Hien thi gio hang + tong tam tinh
    public function index()
    {
        $customerId = Auth::guard("customer")->id();

        $items = GioHang::with("product")
            ->where("user_id", $customerId)
            ->latest()
            ->get();

        $subtotal = $items->sum(function ($item) {
            return $item->product
                ? $item->product->current_price * $item->quantity
                : 0;
        });

        return view("nguoi_dung.MBA_gio_hang", compact("items", "subtotal"));
    }

    // Them san pham vao gio (upsert neu da co)
    public function add(Request $request)
    {
        $data = $request->validate([
            "product_id" => ["required", "integer", "exists:products,id"],
            "quantity" => ["required", "integer", "min:1", "max:99"],
        ]);

        $product = SanPham::where("id", $data["product_id"])
            ->where("status", 1)
            ->first();

        if (!$product) {
            return back()->with("error", "San pham khong ton tai hoac da an.");
        }

        // Kiem tra ton kho
        $customerId = Auth::guard("customer")->id();
        $cart = GioHang::where("user_id", $customerId)
            ->where("product_id", $data["product_id"])
            ->first();

        $newQty = $data["quantity"] + ($cart ? $cart->quantity : 0);
        if ($newQty > $product->stock) {
            return back()->with(
                "error",
                "So luong vuot qua ton kho (" . $product->stock . " sp).",
            );
        }

        if ($cart) {
            $cart->increment("quantity", (int) $data["quantity"]);
        } else {
            GioHang::create([
                "user_id" => $customerId,
                "product_id" => $data["product_id"],
                "quantity" => $data["quantity"],
            ]);
        }

        return back()->with(
            "success",
            'Da them "' . $product->name . '" vao gio hang.',
        );
    }

    // Cap nhat so luong (xoa neu <= 0)
    public function update(Request $request)
    {
        $data = $request->validate([
            "cart_id" => ["required", "integer"],
            "quantity" => ["required", "integer", "min:0", "max:99"],
        ]);

        $customerId = Auth::guard("customer")->id();

        $cart = GioHang::where("id", $data["cart_id"])
            ->where("user_id", $customerId)
            ->first();

        if (!$cart) {
            return back()->with("error", "Khong tim thay mat hang trong gio.");
        }

        if ((int) $data["quantity"] <= 0) {
            $cart->delete();
            return back()->with("success", "Da xoa san pham khoi gio hang.");
        }

        // Kiem tra ton kho
        if ($cart->product && (int) $data["quantity"] > $cart->product->stock) {
            return back()->with("error", "So luong vuot qua ton kho.");
        }

        $cart->update(["quantity" => (int) $data["quantity"]]);
        return back()->with("success", "Da cap nhat so luong.");
    }

    // Xoa 1 dong trong gio
    public function remove($id)
    {
        $customerId = Auth::guard("customer")->id();

        $cart = GioHang::where("id", $id)
            ->where("user_id", $customerId)
            ->first();

        if (!$cart) {
            return back()->with("error", "Khong tim thay mat hang trong gio.");
        }

        $cart->delete();
        return back()->with("success", "Da xoa san pham khoi gio hang.");
    }
}
