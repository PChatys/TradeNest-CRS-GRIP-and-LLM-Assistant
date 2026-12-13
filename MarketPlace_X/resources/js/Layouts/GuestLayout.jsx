import React from "react";
import ApplicationLogo from "@/Components/ApplicationLogo";
import { Link } from "@inertiajs/react";
import "../../css/app.css";

export default function Guest({ children }) {
    return (
        <div className="guest-bg">
            <div className="max-w-[500px]">
                <Link href="/">
                    <ApplicationLogo />
                </Link>
            </div>

            <div className="w-full sm:max-w-md mt-6 px-6 py-4 bg-[#222831] shadow-md overflow-hidden sm:rounded-lg">
                {children}
            </div>
        </div>
    );
}
