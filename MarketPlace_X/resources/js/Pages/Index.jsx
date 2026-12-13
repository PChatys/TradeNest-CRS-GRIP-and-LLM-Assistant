import React, { useState } from "react";
import Navbar from "@/Components/Navbar";
import Footer from "@/Components/Footer";
import ProductsNav from "@/Components/ProductsNav";
import RecommendedProducts from "@/Components/RecommendedProducts";
import RecentlyViewed from "@/Components/RecentlyViewed";
import RandomGroupCategoryProducts from "@/Components/RandomGroupCategoryProducts";
import LoadFavoritesToSessionStorage from "@/Components/LoadFavoritesToSessionStorage";
import ImageBanner from "@/Components/ImageBanner";
import Toast from "@/Components/Toast";
import Chatbot from "@/Components/Chatbot";
import "../../css/Index.css";

export default function Index({ auth, flash }) {
  const [toastType, setToastType] = useState(null);
  const [toastMessage, setToastMessage] = useState("");

  const handleCategoryChange = (categoryType, categoryId, categoryName) => {
    if (categoryId && categoryName) {
      sessionStorage.setItem(
        "selectedCategory",
        JSON.stringify({ categoryType, categoryId, categoryName }),
      );
      window.location.href = `/produkty/${categoryName}`;
    } else {
      window.location.href = `/produkty`;
    }
  };

  const triggerToast = (type, message) => {
    setToastType(null);
    setToastMessage("");

    setTimeout(() => {
      setToastType(type);
      setToastMessage(message);
    }, 100);
  };
  return (
    <>
      {flash?.success && triggerToast("success", flash.success)}
      {flash?.error && triggerToast("error", flash.error)}
      {auth.user && auth.user.type !== 4 && auth.user.type !== 2 && (
        <LoadFavoritesToSessionStorage userId={auth.user.id} />
      )}

      <Navbar user={auth.user} />
      <ProductsNav onCategoryChange={handleCategoryChange} />
      <div className="index-container">
        <ImageBanner />
        <RecommendedProducts auth={auth} />
        <RecentlyViewed auth={auth} />
        <RandomGroupCategoryProducts auth={auth} />
        <RandomGroupCategoryProducts auth={auth} />
        <RandomGroupCategoryProducts auth={auth} />
      </div>
      <Chatbot userId={auth?.user?.id} />
      <Footer />
      <Toast type={toastType} message={toastMessage} />
    </>
  );
}
