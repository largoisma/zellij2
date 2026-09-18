export type Json = string | number | boolean | null | { [key: string]: Json | undefined } | Json[];

export type Database = {
  // Allows to automatically instantiate createClient with right options
  // instead of createClient<Database, { PostgrestVersion: 'XX' }>(URL, KEY)
  __InternalSupabase: {
    PostgrestVersion: "14.5";
  };
  public: {
    Tables: {
      inquiries: {
        Row: {
          attachment_url: string | null;
          company: string | null;
          country: string | null;
          created_at: string;
          dimensions: string | null;
          email: string;
          id: string;
          kind: string;
          message: string | null;
          name: string;
          phone: string | null;
          preferred_colors: string | null;
          project_type: string | null;
          quantity: string | null;
          status: string;
        };
        Insert: {
          attachment_url?: string | null;
          company?: string | null;
          country?: string | null;
          created_at?: string;
          dimensions?: string | null;
          email: string;
          id?: string;
          kind?: string;
          message?: string | null;
          name: string;
          phone?: string | null;
          preferred_colors?: string | null;
          project_type?: string | null;
          quantity?: string | null;
          status?: string;
        };
        Update: {
          attachment_url?: string | null;
          company?: string | null;
          country?: string | null;
          created_at?: string;
          dimensions?: string | null;
          email?: string;
          id?: string;
          kind?: string;
          message?: string | null;
          name?: string;
          phone?: string | null;
          preferred_colors?: string | null;
          project_type?: string | null;
          quantity?: string | null;
          status?: string;
        };
        Relationships: [];
      };
      order_items: {
        Row: {
          id: string;
          line_total: number;
          order_id: string;
          product_id: string | null;
          product_name: string;
          quantity: number;
          unit_price: number;
          variant_summary: string | null;
        };
        Insert: {
          id?: string;
          line_total?: number;
          order_id: string;
          product_id?: string | null;
          product_name: string;
          quantity?: number;
          unit_price?: number;
          variant_summary?: string | null;
        };
        Update: {
          id?: string;
          line_total?: number;
          order_id?: string;
          product_id?: string | null;
          product_name?: string;
          quantity?: number;
          unit_price?: number;
          variant_summary?: string | null;
        };
        Relationships: [
          {
            foreignKeyName: "order_items_order_id_fkey";
            columns: ["order_id"];
            isOneToOne: false;
            referencedRelation: "orders";
            referencedColumns: ["id"];
          },
          {
            foreignKeyName: "order_items_product_id_fkey";
            columns: ["product_id"];
            isOneToOne: false;
            referencedRelation: "products";
            referencedColumns: ["id"];
          },
        ];
      };
      orders: {
        Row: {
          address_line1: string | null;
          address_line2: string | null;
          city: string | null;
          country: string | null;
          created_at: string;
          customer_name: string;
          email: string;
          id: string;
          notes: string | null;
          order_number: string;
          phone: string | null;
          postal_code: string | null;
          shipping: number;
          status: string;
          subtotal: number;
          total: number;
          updated_at: string;
          user_id: string | null;
        };
        Insert: {
          address_line1?: string | null;
          address_line2?: string | null;
          city?: string | null;
          country?: string | null;
          created_at?: string;
          customer_name: string;
          email: string;
          id?: string;
          notes?: string | null;
          order_number?: string;
          phone?: string | null;
          postal_code?: string | null;
          shipping?: number;
          status?: string;
          subtotal?: number;
          total?: number;
          updated_at?: string;
          user_id?: string | null;
        };
        Update: {
          address_line1?: string | null;
          address_line2?: string | null;
          city?: string | null;
          country?: string | null;
          created_at?: string;
          customer_name?: string;
          email?: string;
          id?: string;
          notes?: string | null;
          order_number?: string;
          phone?: string | null;
          postal_code?: string | null;
          shipping?: number;
          status?: string;
          subtotal?: number;
          total?: number;
          updated_at?: string;
          user_id?: string | null;
        };
        Relationships: [];
      };
      posts: {
        Row: {
          author: string | null;
          body: string | null;
          category: string | null;
          cover_url: string | null;
          created_at: string;
          excerpt: string | null;
          id: string;
          published: boolean;
          published_at: string;
          slug: string;
          title: string;
          updated_at: string;
        };
        Insert: {
          author?: string | null;
          body?: string | null;
          category?: string | null;
          cover_url?: string | null;
          created_at?: string;
          excerpt?: string | null;
          id?: string;
          published?: boolean;
          published_at?: string;
          slug: string;
          title: string;
          updated_at?: string;
        };
        Update: {
          author?: string | null;
          body?: string | null;
          category?: string | null;
          cover_url?: string | null;
          created_at?: string;
          excerpt?: string | null;
          id?: string;
          published?: boolean;
          published_at?: string;
          slug?: string;
          title?: string;
          updated_at?: string;
        };
        Relationships: [];
      };
      product_taxonomies: {
        Row: {
          product_id: string;
          taxonomy_id: string;
        };
        Insert: {
          product_id: string;
          taxonomy_id: string;
        };
        Update: {
          product_id?: string;
          taxonomy_id?: string;
        };
        Relationships: [
          {
            foreignKeyName: "product_taxonomies_product_id_fkey";
            columns: ["product_id"];
            isOneToOne: false;
            referencedRelation: "products";
            referencedColumns: ["id"];
          },
          {
            foreignKeyName: "product_taxonomies_taxonomy_id_fkey";
            columns: ["taxonomy_id"];
            isOneToOne: false;
            referencedRelation: "taxonomies";
            referencedColumns: ["id"];
          },
        ];
      };
      product_variants: {
        Row: {
          created_at: string;
          hex: string | null;
          id: string;
          option_type: string;
          price_delta: number;
          product_id: string;
          sort_order: number;
          stock: number;
          value: string;
        };
        Insert: {
          created_at?: string;
          hex?: string | null;
          id?: string;
          option_type: string;
          price_delta?: number;
          product_id: string;
          sort_order?: number;
          stock?: number;
          value: string;
        };
        Update: {
          created_at?: string;
          hex?: string | null;
          id?: string;
          option_type?: string;
          price_delta?: number;
          product_id?: string;
          sort_order?: number;
          stock?: number;
          value?: string;
        };
        Relationships: [
          {
            foreignKeyName: "product_variants_product_id_fkey";
            columns: ["product_id"];
            isOneToOne: false;
            referencedRelation: "products";
            referencedColumns: ["id"];
          },
        ];
      };
      products: {
        Row: {
          best_seller: boolean;
          care: string | null;
          created_at: string;
          description: string | null;
          featured: boolean;
          id: string;
          images: Json;
          in_stock: boolean;
          installation: string | null;
          name: string;
          price: number;
          returns_info: string | null;
          sale_price: number | null;
          sample_price: number | null;
          shipping_info: string | null;
          short_description: string | null;
          sku: string | null;
          slug: string;
          sort_order: number;
          specs: Json;
          status: string;
          stock: number;
          unit: string;
          updated_at: string;
        };
        Insert: {
          best_seller?: boolean;
          care?: string | null;
          created_at?: string;
          description?: string | null;
          featured?: boolean;
          id?: string;
          images?: Json;
          in_stock?: boolean;
          installation?: string | null;
          name: string;
          price?: number;
          returns_info?: string | null;
          sale_price?: number | null;
          sample_price?: number | null;
          shipping_info?: string | null;
          short_description?: string | null;
          sku?: string | null;
          slug: string;
          sort_order?: number;
          specs?: Json;
          status?: string;
          stock?: number;
          unit?: string;
          updated_at?: string;
        };
        Update: {
          best_seller?: boolean;
          care?: string | null;
          created_at?: string;
          description?: string | null;
          featured?: boolean;
          id?: string;
          images?: Json;
          in_stock?: boolean;
          installation?: string | null;
          name?: string;
          price?: number;
          returns_info?: string | null;
          sale_price?: number | null;
          sample_price?: number | null;
          shipping_info?: string | null;
          short_description?: string | null;
          sku?: string | null;
          slug?: string;
          sort_order?: number;
          specs?: Json;
          status?: string;
          stock?: number;
          unit?: string;
          updated_at?: string;
        };
        Relationships: [];
      };
      profiles: {
        Row: {
          created_at: string;
          email: string | null;
          full_name: string | null;
          id: string;
        };
        Insert: {
          created_at?: string;
          email?: string | null;
          full_name?: string | null;
          id: string;
        };
        Update: {
          created_at?: string;
          email?: string | null;
          full_name?: string | null;
          id?: string;
        };
        Relationships: [];
      };
      projects: {
        Row: {
          created_at: string;
          description: string | null;
          featured: boolean;
          gallery: Json;
          id: string;
          image_url: string | null;
          location: string | null;
          product_ids: Json;
          slug: string;
          sort_order: number;
          title: string;
          updated_at: string;
        };
        Insert: {
          created_at?: string;
          description?: string | null;
          featured?: boolean;
          gallery?: Json;
          id?: string;
          image_url?: string | null;
          location?: string | null;
          product_ids?: Json;
          slug: string;
          sort_order?: number;
          title: string;
          updated_at?: string;
        };
        Update: {
          created_at?: string;
          description?: string | null;
          featured?: boolean;
          gallery?: Json;
          id?: string;
          image_url?: string | null;
          location?: string | null;
          product_ids?: Json;
          slug?: string;
          sort_order?: number;
          title?: string;
          updated_at?: string;
        };
        Relationships: [];
      };
      site_settings: {
        Row: {
          key: string;
          updated_at: string;
          value: Json;
        };
        Insert: {
          key: string;
          updated_at?: string;
          value?: Json;
        };
        Update: {
          key?: string;
          updated_at?: string;
          value?: Json;
        };
        Relationships: [];
      };
      subscribers: {
        Row: {
          created_at: string;
          email: string;
          id: string;
        };
        Insert: {
          created_at?: string;
          email: string;
          id?: string;
        };
        Update: {
          created_at?: string;
          email?: string;
          id?: string;
        };
        Relationships: [];
      };
      taxonomies: {
        Row: {
          created_at: string;
          description: string | null;
          featured: boolean;
          hex: string | null;
          id: string;
          image_url: string | null;
          name: string;
          slug: string;
          sort_order: number;
          type: string;
          updated_at: string;
        };
        Insert: {
          created_at?: string;
          description?: string | null;
          featured?: boolean;
          hex?: string | null;
          id?: string;
          image_url?: string | null;
          name: string;
          slug: string;
          sort_order?: number;
          type: string;
          updated_at?: string;
        };
        Update: {
          created_at?: string;
          description?: string | null;
          featured?: boolean;
          hex?: string | null;
          id?: string;
          image_url?: string | null;
          name?: string;
          slug?: string;
          sort_order?: number;
          type?: string;
          updated_at?: string;
        };
        Relationships: [];
      };
      testimonials: {
        Row: {
          author: string;
          created_at: string;
          id: string;
          location: string | null;
          quote: string;
          rating: number;
          role: string | null;
          sort_order: number;
          updated_at: string;
        };
        Insert: {
          author: string;
          created_at?: string;
          id?: string;
          location?: string | null;
          quote: string;
          rating?: number;
          role?: string | null;
          sort_order?: number;
          updated_at?: string;
        };
        Update: {
          author?: string;
          created_at?: string;
          id?: string;
          location?: string | null;
          quote?: string;
          rating?: number;
          role?: string | null;
          sort_order?: number;
          updated_at?: string;
        };
        Relationships: [];
      };
      user_roles: {
        Row: {
          id: string;
          role: Database["public"]["Enums"]["app_role"];
          user_id: string;
        };
        Insert: {
          id?: string;
          role: Database["public"]["Enums"]["app_role"];
          user_id: string;
        };
        Update: {
          id?: string;
          role?: Database["public"]["Enums"]["app_role"];
          user_id?: string;
        };
        Relationships: [];
      };
    };
    Views: {
      [_ in never]: never;
    };
    Functions: {
      has_role: {
        Args: {
          _role: Database["public"]["Enums"]["app_role"];
          _user_id: string;
        };
        Returns: boolean;
      };
      is_admin: { Args: never; Returns: boolean };
    };
    Enums: {
      app_role: "admin" | "staff" | "user";
    };
    CompositeTypes: {
      [_ in never]: never;
    };
  };
};

type DatabaseWithoutInternals = Omit<Database, "__InternalSupabase">;

type DefaultSchema = DatabaseWithoutInternals[Extract<keyof Database, "public">];

export type Tables<
  DefaultSchemaTableNameOrOptions extends
    | keyof (DefaultSchema["Tables"] & DefaultSchema["Views"])
    | { schema: keyof DatabaseWithoutInternals },
  TableName extends (DefaultSchemaTableNameOrOptions extends {
    schema: keyof DatabaseWithoutInternals;
  }
    ? keyof (DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"] &
        DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Views"])
    : never) = never,
> = DefaultSchemaTableNameOrOptions extends {
  schema: keyof DatabaseWithoutInternals;
}
  ? (DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"] &
      DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Views"])[TableName] extends {
      Row: infer R;
    }
    ? R
    : never
  : DefaultSchemaTableNameOrOptions extends keyof (DefaultSchema["Tables"] & DefaultSchema["Views"])
    ? (DefaultSchema["Tables"] & DefaultSchema["Views"])[DefaultSchemaTableNameOrOptions] extends {
        Row: infer R;
      }
      ? R
      : never
    : never;

export type TablesInsert<
  DefaultSchemaTableNameOrOptions extends
    keyof DefaultSchema["Tables"] | { schema: keyof DatabaseWithoutInternals },
  TableName extends (DefaultSchemaTableNameOrOptions extends {
    schema: keyof DatabaseWithoutInternals;
  }
    ? keyof DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"]
    : never) = never,
> = DefaultSchemaTableNameOrOptions extends {
  schema: keyof DatabaseWithoutInternals;
}
  ? DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"][TableName] extends {
      Insert: infer I;
    }
    ? I
    : never
  : DefaultSchemaTableNameOrOptions extends keyof DefaultSchema["Tables"]
    ? DefaultSchema["Tables"][DefaultSchemaTableNameOrOptions] extends {
        Insert: infer I;
      }
      ? I
      : never
    : never;

export type TablesUpdate<
  DefaultSchemaTableNameOrOptions extends
    keyof DefaultSchema["Tables"] | { schema: keyof DatabaseWithoutInternals },
  TableName extends (DefaultSchemaTableNameOrOptions extends {
    schema: keyof DatabaseWithoutInternals;
  }
    ? keyof DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"]
    : never) = never,
> = DefaultSchemaTableNameOrOptions extends {
  schema: keyof DatabaseWithoutInternals;
}
  ? DatabaseWithoutInternals[DefaultSchemaTableNameOrOptions["schema"]]["Tables"][TableName] extends {
      Update: infer U;
    }
    ? U
    : never
  : DefaultSchemaTableNameOrOptions extends keyof DefaultSchema["Tables"]
    ? DefaultSchema["Tables"][DefaultSchemaTableNameOrOptions] extends {
        Update: infer U;
      }
      ? U
      : never
    : never;

export type Enums<
  DefaultSchemaEnumNameOrOptions extends
    keyof DefaultSchema["Enums"] | { schema: keyof DatabaseWithoutInternals },
  EnumName extends (DefaultSchemaEnumNameOrOptions extends {
    schema: keyof DatabaseWithoutInternals;
  }
    ? keyof DatabaseWithoutInternals[DefaultSchemaEnumNameOrOptions["schema"]]["Enums"]
    : never) = never,
> = DefaultSchemaEnumNameOrOptions extends {
  schema: keyof DatabaseWithoutInternals;
}
  ? DatabaseWithoutInternals[DefaultSchemaEnumNameOrOptions["schema"]]["Enums"][EnumName]
  : DefaultSchemaEnumNameOrOptions extends keyof DefaultSchema["Enums"]
    ? DefaultSchema["Enums"][DefaultSchemaEnumNameOrOptions]
    : never;

export type CompositeTypes<
  PublicCompositeTypeNameOrOptions extends
    keyof DefaultSchema["CompositeTypes"] | { schema: keyof DatabaseWithoutInternals },
  CompositeTypeName extends (PublicCompositeTypeNameOrOptions extends {
    schema: keyof DatabaseWithoutInternals;
  }
    ? keyof DatabaseWithoutInternals[PublicCompositeTypeNameOrOptions["schema"]]["CompositeTypes"]
    : never) = never,
> = PublicCompositeTypeNameOrOptions extends {
  schema: keyof DatabaseWithoutInternals;
}
  ? DatabaseWithoutInternals[PublicCompositeTypeNameOrOptions["schema"]]["CompositeTypes"][CompositeTypeName]
  : PublicCompositeTypeNameOrOptions extends keyof DefaultSchema["CompositeTypes"]
    ? DefaultSchema["CompositeTypes"][PublicCompositeTypeNameOrOptions]
    : never;

export const Constants = {
  public: {
    Enums: {
      app_role: ["admin", "staff", "user"],
    },
  },
} as const;
